<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ReportComponentsTest extends TestCase
{
    public function test_table_and_chart_render_prop_values_unchanged_and_in_given_order(): void
    {
        $rows = [
            ['doctor' => 'dr. Zaki', 'visits' => 3, 'revenue_minor' => 1_250_000_50],
            ['doctor' => 'dr. Ana', 'visits' => 12, 'revenue_minor' => 0],
        ];

        $html = Blade::render(<<<'BLADE'
            <x-report.table title="Rincian" :rows="$rows" :money="['revenue_minor']"
                :columns="['doctor' => 'Dokter', 'visits' => 'Kunjungan', 'revenue_minor' => 'Nilai']" />
            <x-report.chart-shell title="Grafik" :items="[['label' => 'dr. Zaki', 'value' => 3], ['label' => 'dr. Ana', 'value' => 12]]" />
            <x-report.kpi-card label="Kunjungan" :value="15" description="Contoh" />
        BLADE, ['rows' => $rows]);

        $this->assertSame(2, substr_count($html, 'data-report-row'));
        $this->assertLessThan(strpos($html, 'dr. Ana'), strpos($html, 'dr. Zaki'));
        $this->assertStringContainsString('Rp 1.250.000,50', $html);
        $this->assertStringContainsString('Rp 0', $html);
        $this->assertStringContainsString('width: 25%', $html);
        $this->assertStringContainsString('width: 100%', $html);
        $this->assertStringContainsString('>15</p>', $html);
        $this->assertSame(1_250_000_50, $rows[0]['revenue_minor']);
    }

    public function test_empty_rows_and_items_show_empty_state(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-report.table title="Rincian" :rows="[]" :columns="['doctor' => 'Dokter']" empty-title="Tidak ada kunjungan" />
            <x-report.chart-shell title="Grafik" :items="[]" />
        BLADE);

        $this->assertSame(2, substr_count($html, 'data-report-empty'));
        $this->assertStringContainsString('Tidak ada kunjungan', $html);
        $this->assertStringNotContainsString('data-report-row', $html);
        $this->assertStringNotContainsString('data-report-bar', $html);
    }

    public function test_filter_bar_shows_branch_select_only_when_branches_are_given(): void
    {
        $withBranches = Blade::render('<x-report.filter-bar from="2026-11-01" to="2026-11-30" timezone="Asia/Jakarta" :branches="[\'a\' => \'Cabang A\', \'b\' => \'Cabang B\']" branch="b" />');
        $withoutBranches = Blade::render('<x-report.filter-bar from="2026-11-01" to="2026-11-30" timezone="Asia/Jakarta" />');

        $this->assertStringContainsString('<option value="b" selected>Cabang B</option>', $withBranches);
        $this->assertStringContainsString('value="2026-11-30"', $withBranches);
        $this->assertStringNotContainsString('name="branch"', $withoutBranches);
    }

    public function test_owner_report_preview_never_mixes_branch_fixtures(): void
    {
        $this->get(route('previews.owner-report', ['branch' => 'bdg', 'from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSeeText('Laporan owner: Cabang Bandung')
            ->assertSeeText('dr. Sinta Wardhani')
            ->assertSeeText('Rp 2.050.000,50')
            ->assertDontSeeText('dr. Maya Putri')
            ->assertDontSeeText('drg. Raka Adinata');

        $this->get(route('previews.owner-report', ['branch' => 'jkt', 'from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSeeText('Belum ada data')
            ->assertDontSeeText('dr. Sinta Wardhani');
    }

    public function test_receipt_preview_shows_amount_and_clinic_local_time(): void
    {
        $this->get(route('previews.receipt'))
            ->assertOk()
            ->assertSeeText('Kuitansi pembayaran')
            ->assertSeeText('RCPT-2026-000123')
            ->assertSeeText('Rp 350.000,50')
            ->assertSeeText('26 Nov 2026 10:15');
    }
}
