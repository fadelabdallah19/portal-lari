<?php

use App\Enums\OrderStatus;
use App\Enums\PromoType;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Event;
use App\Models\JerseySize;
use App\Models\JerseyStock;
use App\Models\Order;
use App\Models\PriceTier;
use App\Models\PromoCode;
use App\Models\Registration;
use App\Models\RpcSlot;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{event: Event, category: Category, user: User}
 */
function makeCheckoutContext(array $categoryAttributes = []): array
{
    $user = User::factory()->create();
    $event = Event::factory()->create([
        'registration_close' => now()->addDays(10)->toDateString(),
        'start_at' => now()->addDays(30),
    ]);
    $category = Category::factory()->for($event)->create(array_merge([
        'quota' => 100,
        'min_age' => 17,
    ], $categoryAttributes));
    PriceTier::factory()->for($category)->create([
        'price' => 200_000,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
    ]);
    JerseySize::factory()->create(['size' => 'M']);
    JerseyStock::factory()->for($event)->create(['size' => 'M', 'prepared' => 100]);

    return compact('event', 'category', 'user');
}

function checkoutPayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'category_id' => $category->id,
        'rpc_slot_id' => '',
        'promo_code' => '',
        'proxy_name' => '',
        'participants' => [
            [
                'name' => 'Pelari Satu',
                'email' => 'pelari@example.test',
                'birth_date' => now()->subYears(25)->toDateString(),
                'jersey_size' => 'M',
                'waiver' => true,
            ],
        ],
    ], $overrides);
}

it('shows the checkout page for a published event', function () {
    ['event' => $event, 'user' => $user] = makeCheckoutContext();

    $this->actingAs($user)
        ->get(route('events.checkout.create', $event->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('events/checkout')
            ->where('event.slug', $event->slug)
            ->has('event.categories', 1)
            ->has('jerseySizes', 1)
            ->where('jerseySizes.0.size', 'M')
            ->where('jerseySizes.0.remaining', 100)
            ->where('runner.email', $user->email));
});

it('forbids internal roles from registering for any event', function (UserRole $role) {
    ['event' => $event, 'category' => $category, 'user' => $user] = makeCheckoutContext();
    $user->forceFill(['role' => $role])->save();

    $this->actingAs($user)
        ->get(route('events.checkout.create', $event->slug))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('events.checkout.store', $event->slug), checkoutPayload($category))
        ->assertForbidden();

    expect(Order::query()->count())->toBe(0);
})->with([
    UserRole::Organizer,
    UserRole::Staff,
    UserRole::Admin,
]);

it('preselects the requested category on checkout', function () {
    ['event' => $event, 'user' => $user] = makeCheckoutContext();
    $secondCategory = Category::factory()->for($event)->create([
        'quota' => 50,
        'min_age' => 17,
    ]);
    PriceTier::factory()->for($secondCategory)->create([
        'price' => 250_000,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('events.checkout.create', [
            'event' => $event->slug,
            'category' => $secondCategory->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('initialCategoryId', $secondCategory->id));
});

it('creates a pending order and locks quota', function () {
    ['event' => $event, 'category' => $category, 'user' => $user] = makeCheckoutContext();

    $response = $this->actingAs($user)
        ->post(route('events.checkout.store', $event->slug), checkoutPayload($category));

    $order = Order::query()->firstOrFail();

    $response->assertRedirect(route('orders.payment', $order));

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->total)->toBe(200_000)
        ->and($order->expires_at)->not->toBeNull()
        ->and($order->registrations)->toHaveCount(1)
        ->and($order->registrations->first()->status)->toBe(RegistrationStatus::Pending)
        ->and($order->registrations->first()->bib)->toBeNull();
});

it('rejects checkout when category quota is not enough', function () {
    ['event' => $event, 'category' => $category, 'user' => $user] = makeCheckoutContext(['quota' => 1]);

    $this->actingAs($user)
        ->from(route('events.checkout.create', $event->slug))
        ->post(route('events.checkout.store', $event->slug), checkoutPayload($category, [
            'participants' => [
                [
                    'name' => 'Pelari Satu',
                    'email' => 'satu@example.test',
                    'birth_date' => now()->subYears(25)->toDateString(),
                    'jersey_size' => 'M',
                    'waiver' => true,
                ],
                [
                    'name' => 'Pelari Dua',
                    'email' => 'dua@example.test',
                    'birth_date' => now()->subYears(24)->toDateString(),
                    'jersey_size' => 'M',
                    'waiver' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors('category_id');

    expect(Order::query()->count())->toBe(0);
});

it('applies a promo code and increments its usage', function () {
    ['event' => $event, 'category' => $category, 'user' => $user] = makeCheckoutContext();
    $promo = PromoCode::factory()->for($event)->create([
        'code' => 'HEMAT25',
        'type' => PromoType::Percent,
        'value' => 25,
        'max_use' => 1,
        'used' => 0,
    ]);

    $this->actingAs($user)
        ->post(route('events.checkout.store', $event->slug), checkoutPayload($category, [
            'promo_code' => 'hemat25',
        ]))
        ->assertRedirect();

    $order = Order::query()->firstOrFail();

    expect($order->discount)->toBe(50_000)
        ->and($order->total)->toBe(150_000)
        ->and($promo->refresh()->used)->toBe(1);
});

it('rejects a promo code that reached its usage limit', function () {
    ['event' => $event, 'category' => $category, 'user' => $user] = makeCheckoutContext();
    PromoCode::factory()->for($event)->create([
        'code' => 'FULL',
        'max_use' => 1,
        'used' => 1,
    ]);

    $this->actingAs($user)
        ->post(route('events.checkout.store', $event->slug), checkoutPayload($category, [
            'promo_code' => 'FULL',
        ]))
        ->assertSessionHasErrors('promo_code');

    expect(Order::query()->count())->toBe(0);
});

it('rejects participants below the category minimum age', function () {
    ['event' => $event, 'category' => $category, 'user' => $user] = makeCheckoutContext(['min_age' => 17]);

    $this->actingAs($user)
        ->post(route('events.checkout.store', $event->slug), checkoutPayload($category, [
            'participants' => [
                [
                    'name' => 'Pelari Muda',
                    'email' => 'muda@example.test',
                    'birth_date' => now()->subYears(12)->toDateString(),
                    'jersey_size' => 'M',
                    'waiver' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors('participants.0.birth_date');

    expect(Order::query()->count())->toBe(0);
});

it('rejects checkout when jersey stock is insufficient', function () {
    ['event' => $event, 'category' => $category, 'user' => $user] = makeCheckoutContext();
    JerseyStock::query()
        ->where('event_id', $event->id)
        ->where('size', 'M')
        ->update(['prepared' => 0]);

    $this->actingAs($user)
        ->post(route('events.checkout.store', $event->slug), checkoutPayload($category))
        ->assertSessionHasErrors('participants');

    expect(Order::query()->count())->toBe(0);
});

it('rejects checkout when jersey stock is not configured', function () {
    ['event' => $event, 'category' => $category, 'user' => $user] = makeCheckoutContext();
    JerseySize::factory()->create(['size' => 'XL']);

    $this->actingAs($user)
        ->post(route('events.checkout.store', $event->slug), checkoutPayload($category, [
            'participants' => [
                [
                    'name' => 'Pelari XL',
                    'email' => 'xl@example.test',
                    'birth_date' => now()->subYears(25)->toDateString(),
                    'jersey_size' => 'XL',
                    'waiver' => true,
                ],
            ],
        ]))
        ->assertSessionHasErrors('participants');

    expect(Order::query()->count())->toBe(0);
});

it('rejects checkout when the rpc slot is full', function () {
    ['event' => $event, 'category' => $category, 'user' => $user] = makeCheckoutContext();
    $slot = RpcSlot::factory()->for($event)->create(['capacity' => 1]);
    Registration::factory()->for($event)->for($category)->create([
        'rpc_slot_id' => $slot->id,
        'status' => RegistrationStatus::Pending,
    ]);

    $this->actingAs($user)
        ->post(route('events.checkout.store', $event->slug), checkoutPayload($category, [
            'rpc_slot_id' => $slot->id,
        ]))
        ->assertSessionHasErrors('rpc_slot_id');

    expect(Order::query()->where('user_id', $user->id)->count())->toBe(0);
});

it('returns not found for checkout of an unpublished event', function () {
    $event = Event::factory()->draft()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('events.checkout.create', $event->slug))
        ->assertNotFound();
});

it('requires authentication to checkout', function () {
    $event = Event::factory()->create();

    $this->get(route('events.checkout.create', $event->slug))
        ->assertRedirect(route('login'));
});

it('does not preselect a category without an active price tier', function () {
    ['event' => $event, 'user' => $user] = makeCheckoutContext();
    $futureCategory = Category::factory()->for($event)->create([
        'quota' => 50,
        'min_age' => 17,
    ]);
    PriceTier::factory()->for($futureCategory)->create([
        'price' => 300_000,
        'starts_on' => now()->addDays(2)->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('events.checkout.create', [
            'event' => $event->slug,
            'category' => $futureCategory->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('initialCategoryId', null)
            ->has('event.categories', 2));
});
