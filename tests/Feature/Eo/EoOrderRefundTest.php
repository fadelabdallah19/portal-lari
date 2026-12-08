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
