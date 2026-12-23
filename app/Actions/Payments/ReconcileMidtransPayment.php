<?php

namespace App\Actions\Payments;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ReconcileMidtransPayment
{
    public function __construct(
        private HandlePaymentWebhook $handlePaymentWebhook,
        private ResolveMidtransPaymentStatus $resolveMidtransPaymentStatus,
    ) {}

    public function handle(Payment $payment): ?Payment
    {
        $serverKey = trim((string) config('payments.midtrans.server_key'));

        if ($serverKey === '' || $payment->gateway_ref === '') {
            return null;
        }

        $payment->loadMissing('order');

        $isProduction = (bool) config('payments.midtrans.is_production', false);
        $baseUrl = $isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->get($baseUrl.'/v2/'.rawurlencode($payment->gateway_ref).'/status');
        } catch (ConnectionException $exception) {
            report($exception);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Midtrans status check failed.', [
                'payment_id' => $payment->id,
                'status' => $response->status(),
            ]);

            return null;
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return null;
        }

        $status = $this->resolveMidtransPaymentStatus->handle($payload);

        if ($status === null || $status === PaymentStatus::Pending) {
            return null;
        }

        $grossAmount = $payload['gross_amount'] ?? null;
        $amount = is_numeric($grossAmount)
            ? (int) round((float) $grossAmount)
            : $payment->amount;

        $paidAt = $payload['settlement_time']
            ?? $payload['transaction_time']
            ?? now()->toIso8601String();

        try {
            return $this->handlePaymentWebhook->handle([
                'order_code' => $payment->order->code,
                'gateway_ref' => $payment->gateway_ref,
                'amount' => $amount,
                'method' => $this->stringValue($payload['payment_type'] ?? null) ?: ($payment->method ?? 'midtrans'),
                'transaction_id' => $this->stringValue($payload['transaction_id'] ?? null) ?: null,
                'status' => $status->value,
                'paid_at' => is_string($paidAt) && $paidAt !== '' ? $paidAt : now()->toIso8601String(),
            ]);
        } catch (ValidationException $exception) {
            Log::warning('Midtrans reconciliation rejected.', [
                'payment_id' => $payment->id,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function stringValue(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value)
            ? (string) $value
            : '';
    }
}
