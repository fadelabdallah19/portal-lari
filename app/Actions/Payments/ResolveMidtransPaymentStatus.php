<?php

namespace App\Actions\Payments;

use App\Enums\PaymentStatus;

class ResolveMidtransPaymentStatus
{
    /**
     * Map a Midtrans transaction payload to the application's payment status.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload): ?PaymentStatus
    {
        $transactionStatus = $this->stringValue($payload['transaction_status'] ?? null);
        $fraudStatus = $this->stringValue($payload['fraud_status'] ?? null);

        return match ($transactionStatus) {
            'capture' => $fraudStatus === 'accept'
                ? PaymentStatus::Paid
                : ($fraudStatus === 'deny' ? PaymentStatus::Failed : PaymentStatus::Pending),
            'settlement' => PaymentStatus::Paid,
            'pending' => PaymentStatus::Pending,
            'deny', 'cancel', 'failure' => PaymentStatus::Failed,
            'expire' => PaymentStatus::Expired,
            'refund', 'partial_refund' => PaymentStatus::Refunded,
            default => null,
        };
    }

    private function stringValue(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value)
            ? (string) $value
            : '';
    }
}
