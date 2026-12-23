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
function makeAdminManagedOrder(): array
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
        'gateway_ref' => 'GW-ADMIN-REFUND-'.Str::uuid(),
        'method' => 'virtual_account',
        'amount' => $order->total,
        'status' => PaymentStatus::Paid,
        'payload' => [],
        'paid_at' => now(),
    ]);

    return compact('user', 'event', 'order', 'registration', 'payment');
}

it('lets an admin list and search orders from every organizer', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();
    ['order' => $firstOrder] = makeAdminManagedOrder();
    ['order' => $secondOrder] = makeAdminManagedOrder();

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders')
            ->has('orders.data', 2));

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['search' => $firstOrder->code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders')
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $firstOrder->id)
            ->where('orders.data.0.code', $firstOrder->code));

    expect($secondOrder->id)->not->toBe($firstOrder->id);
});

it('lets an admin refund a paid order and records an audit log', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();
    ['order' => $order, 'registration' => $registration, 'payment' => $payment] = makeAdminManagedOrder();

    $this->actingAs($admin)
        ->post(route('admin.orders.refund', $order))
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Cancelled)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Refunded);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'order.refunded',
        'subject_id' => $order->id,
        'user_id' => $admin->id,
    ]);
});

it('forbids non-admin users from the admin order page', function () {
    $runner = User::factory()->create();
    ['user' => $organizer, 'order' => $order] = makeAdminManagedOrder();

    $this->actingAs($runner)
        ->get(route('admin.orders.index'))
        ->assertForbidden();

    $this->actingAs($organizer)
        ->post(route('admin.orders.refund', $order))
        ->assertForbidden();

    expect($order->refresh()->status)->toBe(OrderStatus::Paid);
});
