<?php

namespace App\Actions\Payments;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class RefundMidtransPayment
{
    public function handle(Payment $payment): void
    {
        $serverKey = trim((string) config('payments.midtrans.server_key'));

        if ($serverKey === '') {
            throw ValidationException::withMessages([
                'order' => 'Midtrans belum dikonfigurasi untuk refund.',
            ]);
        }

        $isProduction = (bool) config('payments.midtrans.is_production', false);
        $baseUrl = $isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post($baseUrl.'/v2/'.rawurlencode($payment->gateway_ref).'/refund', [
                    'refund_key' => 'refund-'.$payment->gateway_ref,
                    'reason' => 'Refund oleh penyelenggara',
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'order' => 'Tidak dapat terhubung ke Midtrans untuk memproses refund.',
            ]);
        }

        $statusCode = (string) $response->json('status_code', '');

        if (! $response->successful() || ($statusCode !== '' && ! in_array($statusCode, ['200', '201'], true))) {
            Log::error('Midtrans refund failed.', [
                'payment_id' => $payment->id,
                'status' => $response->status(),
                'status_code' => $statusCode,
                'status_message' => $response->json('status_message'),
                'error_messages' => $response->json('error_messages'),
            ]);

            throw ValidationException::withMessages([
                'order' => 'Refund Midtrans gagal diproses. Coba lagi atau proses manual di dashboard Midtrans.',
            ]);
        }
    }
}
