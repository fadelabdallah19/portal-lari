<?php

namespace App\Actions\Payments;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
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

        $statusPayload = $this->fetchStatus($baseUrl, $serverKey, $payment);
        $transactionStatus = $this->stringValue($statusPayload['transaction_status'] ?? null);
        $transactionId = $this->stringValue($statusPayload['transaction_id'] ?? null);

        if ($transactionStatus === 'refund') {
            return;
        }

        if ($transactionStatus !== 'settlement') {
            throw ValidationException::withMessages([
                'order' => $this->nonSettlementMessage($transactionStatus),
            ]);
        }

        if ($transactionId !== '') {
            $this->rememberTransactionId($payment, $transactionId);
        }

        $refundIdentifier = $transactionId !== '' ? $transactionId : $payment->gateway_ref;

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post($baseUrl.'/v2/'.rawurlencode($refundIdentifier).'/refund', [
                    'refund_key' => 'refund-'.$payment->gateway_ref,
                    'amount' => (int) $payment->amount,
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
            $detail = $this->failureDetail($response);

            Log::error('Midtrans refund failed.', [
                'payment_id' => $payment->id,
                'transaction_id' => $transactionId,
                'payment_type' => $this->stringValue($statusPayload['payment_type'] ?? null),
                'refund_identifier' => $refundIdentifier,
                'status' => $response->status(),
                'status_code' => $statusCode,
                'status_message' => $response->json('status_message'),
                'error_messages' => $response->json('error_messages'),
            ]);

            throw ValidationException::withMessages([
                'order' => $this->refundFailureMessage($response, $detail),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchStatus(string $baseUrl, string $serverKey, Payment $payment): array
    {
        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->get($baseUrl.'/v2/'.rawurlencode($payment->gateway_ref).'/status');
        } catch (ConnectionException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'order' => 'Tidak dapat terhubung ke Midtrans untuk memeriksa status transaksi.',
            ]);
        }

        $statusCode = (string) $response->json('status_code', '');
        $payload = $response->json();

        if (
            ! $response->successful()
            || ($statusCode !== '' && $statusCode !== '200')
            || ! is_array($payload)
        ) {
            $detail = $this->failureDetail($response);

            Log::error('Midtrans refund status check failed.', [
                'payment_id' => $payment->id,
                'status' => $response->status(),
                'status_code' => $statusCode,
                'status_message' => $response->json('status_message'),
                'error_messages' => $response->json('error_messages'),
            ]);

            throw ValidationException::withMessages([
                'order' => $this->statusFailureMessage($response, $detail),
            ]);
        }

        return $payload;
    }

    private function statusFailureMessage(Response $response, string $detail): string
    {
        if ($response->status() === 403) {
            return 'Akses API Midtrans ditolak (HTTP 403). Pastikan Server Key Midtrans memiliki izin Core API Read, Snap Checkout Write, dan Refund transaction Write.';
        }

        return $detail !== ''
            ? "Tidak dapat memeriksa status transaksi Midtrans: {$detail}."
            : 'Tidak dapat memeriksa status transaksi Midtrans. Coba lagi.';
    }

    private function refundFailureMessage(Response $response, string $detail): string
    {
        if ($response->status() === 403) {
            return 'Akses refund Midtrans ditolak (HTTP 403). Pastikan Server Key Midtrans memiliki izin Refund transaction Write dan Core API Read.';
        }

        return $detail !== ''
            ? "Refund Midtrans gagal diproses: {$detail}. Coba lagi atau proses manual di dashboard Midtrans."
            : 'Refund Midtrans gagal diproses. Coba lagi atau proses manual di dashboard Midtrans.';
    }

    private function rememberTransactionId(Payment $payment, string $transactionId): void
    {
        $payload = is_array($payment->payload) ? $payment->payload : [];

        if (($payload['transaction_id'] ?? null) === $transactionId) {
            return;
        }

        $payload['transaction_id'] = $transactionId;
        $payment->update(['payload' => $payload]);
    }

    private function nonSettlementMessage(string $transactionStatus): string
    {
        return match ($transactionStatus) {
            'pending' => 'Pembayaran Midtrans belum settlement, refund belum dapat diproses.',
            'partial_refund' => 'Transaksi Midtrans sudah direfund sebagian dan tidak dapat direfund penuh otomatis.',
            '' => 'Status transaksi Midtrans tidak ditemukan, refund belum dapat diproses.',
            default => "Transaksi Midtrans berstatus {$transactionStatus}, belum dapat direfund.",
        };
    }

    private function failureDetail(Response $response): string
    {
        $payload = $response->json();
        $detail = '';

        if (is_array($payload)) {
            $detail = $this->stringValue($payload['status_message'] ?? $payload['error'] ?? null);
            $errors = $payload['error_messages'] ?? null;

            if ($detail === '' && is_array($errors)) {
                $detail = implode(' ', array_filter($errors, 'is_string'));
            } elseif ($detail === '' && is_string($errors)) {
                $detail = $errors;
            }
        }

        return mb_substr(trim($detail, " \t\n\r\0\x0B."), 0, 300);
    }

    private function stringValue(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value)
            ? (string) $value
            : '';
    }
}
