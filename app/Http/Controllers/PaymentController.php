<?php

namespace App\Http\Controllers;

use App\Actions\Payments\HandlePaymentWebhook;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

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
}
