<?php

namespace App\Console\Commands;

use App\Actions\Payments\ReconcileMidtransPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:reconcile {--order= : Reconcile a specific order code}')]
#[Description('Reconcile pending Midtrans payments against the Midtrans status API')]
class ReconcileMidtransPayments extends Command
{
    public function handle(ReconcileMidtransPayment $reconcileMidtransPayment): int
    {
        $orderCode = trim((string) $this->option('order'));

        $query = Payment::query()
            ->with('order')
            ->where('status', PaymentStatus::Pending)
            ->whereHas('order', function ($orderQuery) use ($orderCode): void {
                $orderQuery->where('status', OrderStatus::Pending);

                if ($orderCode !== '') {
                    $orderQuery->where('code', $orderCode);
                }
            });

        $processed = 0;
        $paid = 0;
        $unavailable = 0;

        $query->chunkById(50, function ($payments) use ($reconcileMidtransPayment, &$processed, &$paid, &$unavailable): void {
            foreach ($payments as $payment) {
                if ($payment->gateway_ref !== $payment->order->code) {
                    continue;
                }

                $processed++;
                $result = $reconcileMidtransPayment->handle($payment);

                if ($result?->status === PaymentStatus::Paid) {
                    $paid++;
                } elseif ($result === null) {
                    $unavailable++;
                }
            }
        });

        $this->info("Reconciled {$processed} Midtrans payment(s): {$paid} paid, {$unavailable} pending/unavailable.");

        return self::SUCCESS;
    }
}
