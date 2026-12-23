<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\Organizer;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{user: User, event: Event, order: Order, registration: Registration, payment: Payment}
 */
function makeEoRefundOrder(): array
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Organizer])->save();

    $organizer = Organizer::factory()->for($user)->create();
    $event = Event::factory()->for($organizer)->create();
    $category = Category::factory()->for($event)->create();

    $order = Order::factory()->create([
        'status' => OrderStatus::Paid,
        'total' => 150_000,
    ]);

    $registration = Registration::factory()
        ->for($order)
        ->for($event)
        ->for($category)
        ->create([
            'user_id' => $order->user_id,
            'status' => RegistrationStatus::Paid,
        ]);

    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'gateway_ref' => 'GW-EO-REFUND-'.Str::uuid(),
        'method' => 'virtual_account',
        'amount' => $order->total,
        'status' => PaymentStatus::Paid,
        'payload' => [],
        'paid_at' => now(),
    ]);

    return compact('user', 'event', 'order', 'registration', 'payment');
}

it('lists only orders from the organizer own events', function () {
    ['user' => $organizer, 'order' => $ownOrder] = makeEoRefundOrder();
    ['order' => $otherOrder] = makeEoRefundOrder();

    $this->actingAs($organizer)
        ->get(route('eo.orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('eo/orders')
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $ownOrder->id)
            ->where('orders.data.0.code', $ownOrder->code));
});

it('lets an organizer refund a paid order from their own event', function () {
    ['user' => $organizer, 'order' => $order, 'registration' => $registration, 'payment' => $payment] = makeEoRefundOrder();

    $this->actingAs($organizer)
        ->post(route('eo.orders.refund', $order))
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Cancelled)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Refunded);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'order.refunded',
        'subject_id' => $order->id,
        'user_id' => $organizer->id,
    ]);
});

it('forbids an organizer from refunding another organizer order', function () {
    ['user' => $organizer] = makeEoRefundOrder();
    ['order' => $otherOrder] = makeEoRefundOrder();

    $this->actingAs($organizer)
        ->post(route('eo.orders.refund', $otherOrder))
        ->assertForbidden();

    expect($otherOrder->refresh()->status)->toBe(OrderStatus::Paid);
});

it('forbids runners from the organizer order page', function () {
    $runner = User::factory()->create();

    $this->actingAs($runner)
        ->get(route('eo.orders.index'))
        ->assertForbidden();
});

it('forbids admins from organizer order pages and refunds', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();
    ['order' => $order] = makeEoRefundOrder();

    $this->actingAs($admin)
        ->get(route('eo.orders.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('eo.orders.refund', $order))
        ->assertForbidden();

    expect($order->refresh()->status)->toBe(OrderStatus::Paid);
});

it('refunds a midtrans payment through the midtrans api before updating local state', function () {
    config([
        'payments.midtrans.server_key' => 'test-midtrans-server-key',
        'payments.midtrans.is_production' => false,
    ]);

    ['user' => $organizer, 'order' => $order, 'registration' => $registration, 'payment' => $payment] = makeEoRefundOrder();
    $payment->update([
        'gateway_ref' => $order->code,
        'method' => 'midtrans',
        'payload' => ['provider' => 'midtrans'],
    ]);

    $transactionId = 'midtrans-transaction-123';

    Http::preventStrayRequests();
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/'.$order->code.'/status' => Http::response([
            'status_code' => '200',
            'status_message' => 'Success, transaction is found',
            'order_id' => $order->code,
            'transaction_id' => $transactionId,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'gross_amount' => '150000.00',
        ]),
        'https://api.sandbox.midtrans.com/v2/'.$transactionId.'/refund' => Http::response([
            'status_code' => '200',
            'status_message' => 'Success, refund request is approved',
            'order_id' => $order->code,
            'transaction_id' => $transactionId,
            'transaction_status' => 'refund',
            'refund_key' => 'refund-'.$order->code,
        ]),
    ]);

    $this->actingAs($organizer)
        ->post(route('eo.orders.refund', $order))
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Cancelled)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Refunded)
        ->and($payment->payload['transaction_id'])->toBe($transactionId);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$order->code.'/status'
        && $request->method() === 'GET'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-midtrans-server-key:')));

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$transactionId.'/refund'
        && $request->method() === 'POST'
        && $request['refund_key'] === 'refund-'.$order->code
        && $request['amount'] === 150_000
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-midtrans-server-key:')));
});

it('keeps a midtrans order paid when the refund api fails', function () {
    config([
        'payments.midtrans.server_key' => 'test-midtrans-server-key',
        'payments.midtrans.is_production' => false,
    ]);

    ['user' => $organizer, 'order' => $order, 'registration' => $registration, 'payment' => $payment] = makeEoRefundOrder();
    $payment->update([
        'gateway_ref' => $order->code,
        'method' => 'midtrans',
        'payload' => ['provider' => 'midtrans'],
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/'.$order->code.'/status' => Http::response([
            'status_code' => '200',
            'order_id' => $order->code,
            'transaction_id' => 'midtrans-transaction-failed',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'gross_amount' => '150000.00',
        ]),
        'https://api.sandbox.midtrans.com/v2/midtrans-transaction-failed/refund' => Http::response([
            'status_code' => '412',
            'status_message' => 'Refund rejected',
        ], 412),
    ]);

    $this->actingAs($organizer)
        ->from(route('eo.orders.index'))
        ->post(route('eo.orders.refund', $order))
        ->assertRedirect(route('eo.orders.index'))
        ->assertSessionHasErrors([
            'order' => 'Refund Midtrans gagal diproses: Refund rejected. Coba lagi atau proses manual di dashboard Midtrans.',
        ]);

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Paid)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Paid);

    $this->assertDatabaseMissing('audit_logs', [
        'action' => 'order.refunded',
        'subject_id' => $order->id,
    ]);
});

it('explains when the midtrans server key lacks api permissions', function () {
    config([
        'payments.midtrans.server_key' => 'test-midtrans-server-key',
        'payments.midtrans.is_production' => false,
    ]);

    ['user' => $organizer, 'order' => $order, 'registration' => $registration, 'payment' => $payment] = makeEoRefundOrder();
    $payment->update([
        'gateway_ref' => $order->code,
        'method' => 'midtrans',
        'payload' => ['provider' => 'midtrans'],
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/'.$order->code.'/status' => Http::response([
            'error' => 'Access denied',
        ], 403),
    ]);

    $this->actingAs($organizer)
        ->from(route('eo.orders.index'))
        ->post(route('eo.orders.refund', $order))
        ->assertRedirect(route('eo.orders.index'))
        ->assertSessionHasErrors([
            'order' => 'Akses API Midtrans ditolak (HTTP 403). Pastikan Server Key Midtrans memiliki izin Core API Read, Snap Checkout Write, dan Refund transaction Write.',
        ]);

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Paid)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Paid);
});

it('does not request a midtrans refund before the transaction is settled', function () {
    config([
        'payments.midtrans.server_key' => 'test-midtrans-server-key',
        'payments.midtrans.is_production' => false,
    ]);

    ['user' => $organizer, 'order' => $order, 'registration' => $registration, 'payment' => $payment] = makeEoRefundOrder();
    $payment->update([
        'gateway_ref' => $order->code,
        'method' => 'midtrans',
        'payload' => ['provider' => 'midtrans'],
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/'.$order->code.'/status' => Http::response([
            'status_code' => '200',
            'order_id' => $order->code,
            'transaction_id' => 'midtrans-transaction-pending',
            'transaction_status' => 'pending',
            'payment_type' => 'qris',
            'gross_amount' => '150000.00',
        ]),
    ]);

    $this->actingAs($organizer)
        ->from(route('eo.orders.index'))
        ->post(route('eo.orders.refund', $order))
        ->assertRedirect(route('eo.orders.index'))
        ->assertSessionHasErrors([
            'order' => 'Pembayaran Midtrans belum settlement, refund belum dapat diproses.',
        ]);

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Paid);

    Http::assertSentCount(1);
});
