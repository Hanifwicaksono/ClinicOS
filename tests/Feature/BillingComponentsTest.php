<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class BillingComponentsTest extends TestCase
{
    public function test_invoice_items_render_lines_in_order_with_total_and_doctor_adjustment(): void
    {
        $lines = [
            ['service_name' => 'Konsultasi Umum', 'quantity' => 1, 'legal_unit_minor' => 150_000_00, 'provided_minor' => 150_000_00],
            ['service_name' => 'Perawatan Luka', 'quantity' => 2, 'legal_unit_minor' => 75_000_00, 'provided_minor' => 100_000_50],
        ];

        $html = Blade::render('<x-billing.invoice-items :lines="$lines" :total-minor="25000050" />', ['lines' => $lines]);

        $this->assertSame(2, substr_count($html, 'data-invoice-row'));
        $this->assertSame(2, substr_count($html, 'data-invoice-card'));
        $this->assertLessThan(strpos($html, 'Perawatan Luka'), strpos($html, 'Konsultasi Umum'));
        $this->assertStringContainsString('Rp 250.000,50', $html);
        $this->assertStringContainsString('Rp 100.000,50', $html);
        // Only the reduced line is marked, once in the table and once in its mobile card.
        $this->assertSame(2, substr_count($html, 'Disesuaikan dokter'));
    }

    public function test_invoice_items_show_empty_state_without_lines(): void
    {
        $html = Blade::render('<x-billing.invoice-items :lines="[]" :total-minor="0" />');

        $this->assertStringContainsString('Belum ada layanan yang disahkan dokter', $html);
        $this->assertStringNotContainsString('data-invoice-row', $html);
        $this->assertStringNotContainsString('Total', $html);
    }

    public function test_payment_status_card_gives_each_status_its_own_title_and_never_calls_partial_or_writeoff_paid(): void
    {
        $titles = [
            'DRAFT' => 'Tagihan belum final',
            'NO_PAYMENT_DUE' => 'Tanpa tagihan',
            'UNPAID' => 'Belum dibayar',
            'PARTIALLY_PAID' => 'Dibayar sebagian',
            'PAID' => 'Lunas',
            'SETTLED' => 'Selesai dengan penghapusan piutang',
            'SOMETHING_NEW' => 'Status belum dikenali',
        ];

        foreach ($titles as $status => $title) {
            $html = $this->renderStatusCard(['status' => $status, 'billed_minor' => 200_000_00, 'paid_minor' => 50_000_00, 'writeoff_minor' => 30_000_00, 'due_minor' => 120_000_00]);

            $this->assertStringContainsString($title, $html, $status);

            if (in_array($status, ['PARTIALLY_PAID', 'SETTLED', 'SOMETHING_NEW'], true)) {
                $this->assertStringNotContainsString('Lunas', $html, $status);
            }
        }

        $this->assertStringContainsString('Terbayar Rp 50.000 dari Rp 200.000; sisa Rp 120.000', preg_replace('/\s+/', ' ', strip_tags($this->renderStatusCard(['status' => 'PARTIALLY_PAID', 'billed_minor' => 200_000_00, 'paid_minor' => 50_000_00, 'due_minor' => 150_000_00 - 30_000_00]))));
        $this->assertStringContainsString('Jangan anggap tagihan ini lunas', $this->renderStatusCard(['status' => 'SOMETHING_NEW']));
    }

    public function test_payment_status_card_keeps_pending_funds_and_refund_apart_from_payment(): void
    {
        $html = $this->renderStatusCard(['status' => 'UNPAID', 'billed_minor' => 100_000_00, 'due_minor' => 100_000_00, 'unallocated_minor' => 20_000_00, 'refund_status' => 'REFUND_DUE'], 75_000_00);

        $this->assertStringContainsString('data-pending-verification', $html);
        $this->assertStringContainsString('Rp 75.000', $html);
        $this->assertMatchesRegularExpression('/Terbayar \(terverifikasi\)<\/dt><dd[^>]*><span[^>]*>Rp 0<\/span>/', $html);
        $this->assertStringContainsString('data-refund-status="REFUND_DUE"', $html);
        $this->assertStringContainsString('Dana belum dialokasikan', $html);

        $patientHtml = $this->renderStatusCard(['status' => 'UNPAID', 'billed_minor' => 100_000_00, 'due_minor' => 100_000_00, 'unallocated_minor' => 20_000_00, 'excess_minor' => 5_000_00], forPatient: true);
        $this->assertStringNotContainsString('Dana belum dialokasikan', $patientHtml);
        $this->assertStringNotContainsString('Kelebihan alokasi', $patientHtml);

        $compact = $this->renderStatusCard(['status' => 'UNPAID', 'billed_minor' => 100_000_00, 'due_minor' => 100_000_00, 'refund_status' => 'REFUND_DUE'], 75_000_00, compact: true);
        $this->assertStringContainsString('Belum dibayar', $compact);
        $this->assertStringContainsString('Sisa', $compact);
        $this->assertStringNotContainsString('data-pending-verification', $compact);
        $this->assertStringNotContainsString('<dl', $compact);
    }

    public function test_transaction_list_explains_each_status_and_offers_retry_only_for_failed_receipts(): void
    {
        $transaction = fn (int $id, string $status, array $extra = []): array => $extra + [
            'id' => $id, 'kind' => 'PAYMENT', 'method' => 'QRIS', 'amount_minor' => 125_000_50, 'status' => $status,
            'created_at' => '2026-12-05T03:00:00Z', 'verified_at' => null, 'failure_reason' => null,
        ];
        $transactions = [
            $transaction(1, 'PENDING_VERIFICATION'),
            $transaction(2, 'VERIFIED', ['method' => 'CASH', 'verified_at' => '2026-12-05T03:30:00Z']),
            $transaction(3, 'FAILED', ['method' => 'TRANSFER', 'failure_reason' => 'Dana tidak masuk rekening']),
        ];

        $html = Blade::render('<x-billing.transaction-list :transactions="$transactions" timezone="Asia/Jakarta" operate />', ['transactions' => $transactions]);

        $this->assertStringContainsString('Belum dihitung sampai dana dicek', $html);
        $this->assertStringContainsString('Dihitung sebagai pembayaran', $html);
        $this->assertStringContainsString('Tidak dihitung', $html);
        $this->assertStringContainsString('diverifikasi 05 Dec 2026 10:30', $html);
        $this->assertStringContainsString('Alasan gagal: Dana tidak masuk rekening', $html);
        $this->assertSame(1, substr_count($html, 'data-billing-retry'));
        $this->assertStringContainsString('125000.50', $html);
        $this->assertStringContainsString(route('patient-billing.transaction', [1, 'verify']), $html);
        $this->assertStringNotContainsString(route('patient-billing.transaction', [2, 'verify']), $html);

        $readOnly = Blade::render('<x-billing.transaction-list :transactions="$transactions" timezone="Asia/Jakarta" />', ['transactions' => $transactions]);
        $this->assertStringNotContainsString('data-billing-retry', $readOnly);
        $this->assertStringNotContainsString('<form', $readOnly);
        $this->assertStringNotContainsString('Dana tidak masuk rekening', $readOnly);
    }

    public function test_receipt_preview_is_labelled_unofficial_and_prints_through_the_official_route(): void
    {
        $document = [
            'id' => 42, 'document_number' => 'FIN-1-00000042', 'kind' => 'DEPOSIT_RECEIPT', 'status' => 'ISSUED',
            'snapshot' => [
                'clinic' => ['name' => 'Klinik Sehat Sentosa', 'address' => 'Jl. Dago 1', 'phone' => '022-1'],
                'patient' => ['name' => 'Siti Aminah'], 'bill_number' => 'BILL-9', 'amount_minor' => 50_000_00,
                'method' => 'CASH', 'occurred_at' => '2026-12-05T03:00:00Z', 'timezone' => 'Asia/Jakarta',
            ],
        ];

        $html = Blade::render('<x-billing.receipt-preview :document="$document" operate />', ['document' => $document]);

        $this->assertStringContainsString('Pratinjau — bukan dokumen resmi', $html);
        $this->assertStringContainsString('Kuitansi deposit', $html);
        $this->assertStringContainsString('FIN-1-00000042', $html);
        $this->assertStringContainsString('Rp 50.000', $html);
        $this->assertStringContainsString('05 Dec 2026 10:00', $html);
        $this->assertStringContainsString('action="'.route('patient-billing.documents.print', 42).'"', $html);
        $this->assertStringContainsString('recipient_identity_verified', $html);
        $this->assertStringNotContainsString('Dokumen historis telah dikoreksi', $html);

        $patientView = Blade::render('<x-billing.receipt-preview :document="$document" />', ['document' => ['status' => 'SUPERSEDED'] + $document]);
        $this->assertStringNotContainsString('recipient_identity_verified', $patientView);
        $this->assertStringContainsString('Dokumen historis telah dikoreksi', $patientView);
    }

    public function test_submit_button_carries_loading_label_and_feedback_has_an_alert_target(): void
    {
        $html = Blade::render('<x-billing.form-feedback /><x-billing.submit-button variant="secondary">Simpan</x-billing.submit-button>');

        $this->assertStringContainsString('data-care-error role="alert"', $html);
        $this->assertStringNotContainsString('role="status"', $html);
        $this->assertStringContainsString('<button type="submit" data-loading-label="Menyimpan…" class="clinic-button-secondary">Simpan</button>', $html);
    }

    public function test_cashier_preview_shows_every_status_and_the_three_submit_states(): void
    {
        $response = $this->get(route('previews.cashier'))->assertOk();

        foreach (['DRAFT', 'NO_PAYMENT_DUE', 'UNPAID', 'PARTIALLY_PAID', 'PAID', 'SETTLED', 'ON_HOLD'] as $status) {
            $response->assertSee('data-status="'.$status.'"', false);
        }
        foreach (['REFUND_DUE', 'PENDING', 'COMPLETED'] as $refund) {
            $response->assertSee('data-refund-status="'.$refund.'"', false);
        }
        foreach (['loading', 'failed', 'success'] as $state) {
            $response->assertSee('data-mock-state="'.$state.'"', false);
        }
        $response->assertSee('aria-busy="true"', false)
            ->assertSeeText('Menyimpan…')
            ->assertSeeText('Nominal melebihi sisa kewajiban')
            ->assertSee('data-billing-receive', false)
            ->assertSee('data-billing-retry', false)
            ->assertSee('data-receipt-preview', false)
            ->assertSeeText('Belum ada layanan yang disahkan dokter');
    }

    /** @param array<string, int|string> $balance */
    private function renderStatusCard(array $balance, int $pendingMinor = 0, bool $compact = false, bool $forPatient = false): string
    {
        $balance += ['billed_minor' => 0, 'paid_minor' => 0, 'writeoff_minor' => 0, 'due_minor' => 0, 'excess_minor' => 0, 'unallocated_minor' => 0, 'refund_status' => 'NONE'];

        return Blade::render(
            '<x-billing.payment-status-card :balance="$balance" :pending-verification-minor="$pending" :compact="$compact" :for-patient="$forPatient" />',
            ['balance' => $balance, 'pending' => $pendingMinor, 'compact' => $compact, 'forPatient' => $forPatient],
        );
    }
}
