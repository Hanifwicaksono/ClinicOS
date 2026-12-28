<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\PaymentStatus;
use App\Services\DokuClient;
use App\Services\DokuPaymentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Throwable;

#[Signature('payments:reconcile {--late : Check invoices that expired in the last three days instead of open ones}')]
#[Description('Settle pending DOKU payments whose notification never arrived')]
class ReconcilePayments extends Command
{
    public function handle(DokuClient $dokuClient, DokuPaymentService $paymentService): int
    {
        $openSince = now()->subMinutes(10);
        $settled = 0;

        $payments = Payment::query()
            ->where('provider', 'doku')
            ->where('status', PaymentStatus::Pending)
            ->when(
                $this->option('late'),
                fn ($query) => $query->where('expires_at', '<', $openSince)->where('expires_at', '>=', now()->subDays(3)),
                fn ($query) => $query->where('expires_at', '>=', $openSince),
            )
            // A rejected result needs a human; checking again would only repeat the audit entry.
            ->whereDoesntHave('events', fn ($query) => $query->where('source', 'reconciliation')->where('result', 'like', 'rejected_%'))
            ->latest('id')
            // shortcut: newest 50 per run, move to queued checks when more invoices are open at once.
            ->limit(50)
            ->get();

        foreach ($payments as $payment) {
            try {
                $response = $dokuClient->checkStatus($payment);
                $status = strtoupper(trim((string) data_get($response['payload'], 'transaction.status', '')));

                // Non-final answers are not stored, so the payment history stays readable.
                if (! in_array($status, ['SUCCESS', 'EXPIRED'], true)) {
                    continue;
                }

                $paymentService->processProviderPayload(
                    $response['request_id'],
                    'reconciliation',
                    $response['payload'],
                    $response['raw_payload'],
                );
                $settled++;
            } catch (ConnectionException $exception) {
                report($exception);

                return self::FAILURE;
            } catch (Throwable $exception) {
                // DOKU answers 404 until the customer picks a payment method.
                if (! $exception instanceof RequestException || $exception->response->status() !== 404) {
                    report($exception);
                }
            }
        }

        $this->info('Processed '.$settled.' of '.$payments->count().' pending payment(s).');

        return self::SUCCESS;
    }
}
