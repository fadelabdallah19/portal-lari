<?php

namespace App\Http\Controllers;

use App\Actions\Payments\CreateMidtransTransaction;
use App\Actions\Payments\HandlePaymentWebhook;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PaymentController extends Controller
{
    public function show(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->load(['registrations.event', 'registrations.category', 'payments']);

        return Inertia::render('orders/payment', [
            'order' => [
                'id' => $order->id,
                'code' => $order->code,
                'status' => $order->status->value,
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'fee' => $order->fee,
                'total' => $order->total,
                'expiresAt' => $order->expires_at?->toIso8601String(),
                'paidAt' => $order->payments
                    ->firstWhere('status', PaymentStatus::Paid)?->paid_at?->toIso8601String(),
                'event' => [
                    'slug' => $order->registrations->first()?->event?->slug,
                    'name' => $order->registrations->first()?->event?->name,
                ],
                'registrations' => $order->registrations->map(fn ($registration) => [
                    'id' => $registration->id,
                    'name' => $registration->participant_name,
                    'category' => $registration->category->name,
                    'price' => $registration->price,
                    'bib' => $registration->bib,
                ])->values()->all(),
                'payments' => $order->payments->map(fn ($payment) => [
                    'gatewayRef' => $payment->gateway_ref,
                    'method' => $payment->method,
                    'amount' => $payment->amount,
                    'status' => $payment->status->value,
                    'paidAt' => $payment->paid_at?->toIso8601String(),
                ])->values()->all(),
            ],
            'sandbox' => (bool) config('payments.sandbox', true),
            'midtrans' => [
                'enabled' => $this->midtransConfigured(),
                'sandbox' => ! (bool) config('payments.midtrans.is_production', false),
            ],
        ]);
    }

    public function simulate(Request $request, Order $order, HandlePaymentWebhook $handlePaymentWebhook): RedirectResponse
    {
        abort_unless((bool) config('payments.sandbox', true), 404);
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status === OrderStatus::Paid) {
            return to_route('tickets.index');
        }

        if ($order->status !== OrderStatus::Pending) {
            return back()->withErrors(['payment' => 'Order ini sudah tidak dapat dibayar.']);
        }

        $handlePaymentWebhook->handle([
            'order_code' => $order->code,
            'gateway_ref' => 'SIM-'.(string) Str::ulid(),
            'amount' => $order->total,
            'method' => 'sandbox',
            'status' => PaymentStatus::Paid->value,
            'paid_at' => now()->toIso8601String(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pembayaran sandbox berhasil.']);

        return to_route('tickets.index');
    }

    public function payWithMidtrans(
        Request $request,
        Order $order,
        CreateMidtransTransaction $createMidtransTransaction,
    ): SymfonyResponse {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status === OrderStatus::Paid) {
            return to_route('tickets.index');
        }

        if ($order->status !== OrderStatus::Pending) {
            return back()->withErrors(['payment' => 'Order ini sudah tidak dapat dibayar.']);
        }

        if ($order->expires_at !== null && $order->expires_at->isPast()) {
            return back()->withErrors(['payment' => 'Order sudah kedaluwarsa.']);
        }

        $redirectUrl = $createMidtransTransaction->handle($order, $request->user());

        return Inertia::location($redirectUrl);
    }

    public function webhook(Request $request, HandlePaymentWebhook $handlePaymentWebhook): JsonResponse
    {
        $secret = (string) config('payments.webhook_secret');

        abort_if($secret === '', 503, 'Payment webhook is not configured.');

        $signature = (string) $request->header('X-Payment-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid payload.'], 422);
        }

        $payment = $handlePaymentWebhook->handle($payload);

        return response()->json([
            'status' => 'ok',
            'payment_id' => $payment->id,
            'payment_status' => $payment->status->value,
        ]);
    }

    public function midtransWebhook(Request $request, HandlePaymentWebhook $handlePaymentWebhook): JsonResponse
    {
        $serverKey = trim((string) config('payments.midtrans.server_key'));
        $signatureSecretKey = trim((string) config('payments.midtrans.signature_secret_key'));
        $signatureKey = $signatureSecretKey !== '' ? $signatureSecretKey : $serverKey;

        if ($signatureKey === '') {
            return response()->json(['message' => 'Midtrans is not configured.'], 503);
        }

        $payload = $request->all();
        $orderCode = $this->stringValue($payload['order_id'] ?? null);
        $statusCode = $this->stringValue($payload['status_code'] ?? null);
        $grossAmount = $this->stringValue($payload['gross_amount'] ?? null);
        $signature = $this->stringValue($payload['signature_key'] ?? null);

        $expectedSignature = hash('sha512', $orderCode.$statusCode.$grossAmount.$signatureKey);

        if (
            $orderCode === ''
            || $signature === ''
            || ! hash_equals($expectedSignature, $signature)
        ) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        if (! is_numeric($grossAmount)) {
            return response()->json(['message' => 'Invalid gross amount.'], 422);
        }

        $paymentStatus = $this->midtransPaymentStatus($payload);

        if ($paymentStatus === null) {
            return response()->json(['status' => 'ignored']);
        }

        $paidAt = $this->stringValue(
            $payload['settlement_time']
                ?? $payload['transaction_time']
                ?? null,
        );

        try {
            $payment = $handlePaymentWebhook->handle([
                'order_code' => $orderCode,
                'gateway_ref' => $orderCode,
                'amount' => (int) round((float) $grossAmount),
                'method' => $this->stringValue($payload['payment_type'] ?? null) ?: 'midtrans',
                'status' => $paymentStatus->value,
                'paid_at' => $paidAt !== '' ? $paidAt : now()->toIso8601String(),
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }

        return response()->json([
            'status' => 'ok',
            'payment_id' => $payment->id,
            'payment_status' => $payment->status->value,
        ]);
    }

    private function midtransConfigured(): bool
    {
        return trim((string) config('payments.midtrans.server_key')) !== '';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function midtransPaymentStatus(array $payload): ?PaymentStatus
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
