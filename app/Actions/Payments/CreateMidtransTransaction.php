<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CreateMidtransTransaction
{
    public function handle(Order $order, User $user): string
    {
        $serverKey = trim((string) config('payments.midtrans.server_key'));

        if ($serverKey === '') {
            throw ValidationException::withMessages([
                'payment' => 'Midtrans belum dikonfigurasi.',
            ]);
        }

        if ($order->status !== OrderStatus::Pending) {
            throw ValidationException::withMessages([
                'payment' => 'Order ini sudah tidak dapat dibayar.',
            ]);
        }

        $existingPayment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway_ref', $order->code)
            ->where('status', PaymentStatus::Pending)
            ->first();

        $existingRedirectUrl = is_array($existingPayment?->payload)
            ? ($existingPayment->payload['redirect_url'] ?? null)
            : null;

        if (is_string($existingRedirectUrl) && $existingRedirectUrl !== '') {
            return $existingRedirectUrl;
        }

        $isProduction = (bool) config('payments.midtrans.is_production', false);
        $baseUrl = $isProduction
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        $enabledPayments = config('payments.midtrans.enabled_payments');

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post($baseUrl.'/snap/v1/transactions', [
                    'transaction_details' => [
                        'order_id' => $order->code,
                        'gross_amount' => (int) $order->total,
                    ],
                    'customer_details' => [
                        'first_name' => $user->name,
                        'email' => $user->email,
                        'phone' => $user->phone ?? '',
                    ],
                    'enabled_payments' => is_array($enabledPayments) ? $enabledPayments : [],
                    'callbacks' => [
                        'finish' => route('orders.payment', $order),
                    ],
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'payment' => 'Tidak dapat terhubung ke Midtrans. Silakan coba lagi.',
            ]);
        }

        if (! $response->successful()) {
            Log::error('Midtrans Snap transaction creation failed.', [
                'order_id' => $order->id,
                'status' => $response->status(),
                'error_messages' => $response->json('error_messages'),
            ]);

            throw ValidationException::withMessages([
                'payment' => 'Gagal membuat transaksi Midtrans. Silakan coba lagi.',
            ]);
        }

        $redirectUrl = $response->json('redirect_url');
        $token = $response->json('token');

        if (! is_string($redirectUrl) || $redirectUrl === '') {
            Log::error('Midtrans Snap response did not include a redirect URL.', [
                'order_id' => $order->id,
                'status' => $response->status(),
            ]);

            throw ValidationException::withMessages([
                'payment' => 'Respons Midtrans tidak valid. Silakan coba lagi.',
            ]);
        }

        Payment::query()->updateOrCreate(
            ['gateway_ref' => $order->code],
            [
                'order_id' => $order->id,
                'method' => 'midtrans',
                'amount' => $order->total,
                'status' => PaymentStatus::Pending,
                'payload' => [
                    'provider' => 'midtrans',
                    'environment' => $isProduction ? 'production' : 'sandbox',
                    'token' => is_string($token) ? $token : null,
                    'redirect_url' => $redirectUrl,
                ],
                'paid_at' => null,
            ],
        );

        return $redirectUrl;
    }
}
