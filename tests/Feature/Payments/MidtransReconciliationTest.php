<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Mail\RegistrationPaid;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PriceTier;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config([
        'payments.midtrans.server_key' => 'test-midtrans-server-key',
        'payments.midtrans.client_key' => 'test-midtrans-client-key',
        'payments.midtrans.is_production' => false,
    ]);
});

/**
 * @return array{order: Order, registration: Registration, payment: Payment, user: User}
 */
function makeReconcilableMidtransOrder(): array
{
    $user = User::factory()->create();
    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create(['bib_prefix' => 'REC']);
    PriceTier::factory()->for($category)->create();

    $order = Order::factory()->create([
        'user_id' => $user->id,
        'subtotal' => 180_000,
        'discount' => 0,
        'fee' => 0,
        'total' => 180_000,
        'status' => OrderStatus::Pending,
        'expires_at' => now()->addDay(),
    ]);

    $registration = Registration::factory()
        ->for($order)
        ->for($event)
        ->for($category)
        ->create([
            'user_id' => $user->id,
            'status' => RegistrationStatus::Pending,
            'bib' => null,
        ]);

    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'gateway_ref' => $order->code,
        'method' => 'midtrans',
        'amount' => $order->total,
        'status' => PaymentStatus::Pending,
        'payload' => [
            'provider' => 'midtrans',
            'environment' => 'sandbox',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/test',
        ],
        'paid_at' => null,
    ]);

    return compact('order', 'registration', 'payment', 'user');
}

it('reconciles a pending midtrans payment from the status api', function () {
    Mail::fake();
    ['order' => $order, 'registration' => $registration, 'payment' => $payment] = makeReconcilableMidtransOrder();

    Http::preventStrayRequests();
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/'.$order->code.'/status' => Http::response([
            'status_code' => '200',
            'status_message' => 'Success, transaction is found',
            'order_id' => $order->code,
            'transaction_id' => 'midtrans-reconcile-123',
            'gross_amount' => '180000.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_time' => '2026-12-23 10:00:00',
            'settlement_time' => '2026-12-23 10:01:00',
        ]),
    ]);

    $this->artisan('payments:reconcile')
        ->expectsOutput('Reconciled 1 Midtrans payment(s): 1 paid, 0 pending/unavailable.')
        ->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Paid)
        ->and($registration->refresh()->bib)->toStartWith('REC-')
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment->payload['transaction_id'])->toBe('midtrans-reconcile-123');

    Mail::assertQueued(RegistrationPaid::class, 1);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$order->code.'/status'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-midtrans-server-key:')));
});

it('leaves an order pending when midtrans reports a pending transaction', function () {
    Mail::fake();
    ['order' => $order, 'payment' => $payment] = makeReconcilableMidtransOrder();

    Http::preventStrayRequests();
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/'.$order->code.'/status' => Http::response([
            'status_code' => '200',
            'order_id' => $order->code,
            'gross_amount' => '180000.00',
            'transaction_status' => 'pending',
            'payment_type' => 'bank_transfer',
        ]),
    ]);

    $this->artisan('payments:reconcile')->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Pending);

    Mail::assertNothingQueued();
});

it('keeps the order pending when the midtrans status api fails', function () {
    ['order' => $order, 'payment' => $payment] = makeReconcilableMidtransOrder();

    Http::preventStrayRequests();
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/'.$order->code.'/status' => Http::response([
            'status_code' => '500',
            'status_message' => 'Internal server error',
        ], 500),
    ]);

    $this->artisan('payments:reconcile')
        ->expectsOutput('Reconciled 1 Midtrans payment(s): 0 paid, 1 pending/unavailable.')
        ->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

it('skips non-midtrans pending payments during reconciliation', function () {
    ['order' => $order, 'payment' => $payment] = makeReconcilableMidtransOrder();
    $payment->update(['gateway_ref' => 'SIM-'.fake()->uuid(), 'method' => 'sandbox']);

    Http::preventStrayRequests();

    $this->artisan('payments:reconcile')
        ->expectsOutput('Reconciled 0 Midtrans payment(s): 0 paid, 0 pending/unavailable.')
        ->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
    Http::assertNothingSent();
});
