<?php

use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Registration;
use App\Models\User;

/**
 * @return array{order: Order, registration: Registration, user: User}
 */
function makeCancellableOrder(array $orderAttributes = []): array
{
    $user = User::factory()->create();
    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create();
    $order = Order::factory()->create(array_merge([
        'user_id' => $user->id,
        'status' => OrderStatus::Pending,
    ], $orderAttributes));
    $registration = Registration::factory()->for($order)->for($event)->for($category)->create([
        'user_id' => $user->id,
        'status' => RegistrationStatus::Pending,
    ]);

    return compact('order', 'registration', 'user');
}

it('lets an owner cancel a pending order and releases promo usage', function () {
    ['order' => $order, 'registration' => $registration, 'user' => $user] = makeCancellableOrder();
    $promo = PromoCode::factory()->for(Event::factory())->create(['used' => 1]);
    $order->update(['promo_code_id' => $promo->id]);

    $this->actingAs($user)
        ->post(route('orders.cancel', $order))
        ->assertRedirect(route('tickets.index'));

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Cancelled)
        ->and($promo->refresh()->used)->toBe(0);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'order.cancelled',
        'subject_id' => $order->id,
        'user_id' => $user->id,
    ]);
});

it('forbids another user from cancelling an order', function () {
    ['order' => $order] = makeCancellableOrder();
    $other = User::factory()->create();

    $this->actingAs($other)
        ->post(route('orders.cancel', $order))
        ->assertForbidden();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
});

it('does not let a participant cancel a paid order', function () {
    ['order' => $order, 'user' => $user] = makeCancellableOrder([
        'status' => OrderStatus::Paid,
    ]);

    $this->actingAs($user)
        ->from(route('orders.payment', $order))
        ->post(route('orders.cancel', $order))
        ->assertRedirect(route('orders.payment', $order))
        ->assertSessionHasErrors('order');

    expect($order->refresh()->status)->toBe(OrderStatus::Paid);
});
