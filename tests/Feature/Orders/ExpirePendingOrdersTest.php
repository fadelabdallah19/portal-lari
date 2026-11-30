<?php

use App\Enums\OrderStatus;
use App\Enums\PromoType;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Registration;

it('expires overdue pending orders and releases promo usage', function () {
    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create();
    $promo = PromoCode::factory()->for($event)->create([
        'code' => 'EXPIRED',
        'type' => PromoType::Percent,
        'value' => 10,
        'max_use' => 5,
        'used' => 1,
    ]);
    $order = Order::factory()->create([
        'status' => OrderStatus::Pending,
        'expires_at' => now()->subMinutes(10),
        'promo_code_id' => $promo->id,
    ]);
    $registration = Registration::factory()
        ->for($order)
        ->for($event)
        ->for($category)
        ->create(['status' => RegistrationStatus::Pending]);

    $this->artisan('orders:expire')
        ->expectsOutput('Expired 1 pending order(s).')
        ->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Expired)
        ->and($promo->refresh()->used)->toBe(0);
});

it('leaves paid and unexpired orders untouched', function () {
    $paid = Order::factory()->create([
        'status' => OrderStatus::Paid,
        'expires_at' => now()->subDay(),
    ]);
    $pending = Order::factory()->create([
        'status' => OrderStatus::Pending,
        'expires_at' => now()->addHour(),
    ]);

    $this->artisan('orders:expire')
        ->expectsOutput('Expired 0 pending order(s).')
        ->assertSuccessful();

    expect($paid->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($pending->refresh()->status)->toBe(OrderStatus::Pending);
});

it('purges handover proof files for events finished more than 30 days ago', function () {
    Storage::fake('local');

    $oldEvent = Event::factory()->create(['start_at' => now()->subDays(45)]);
    $recentEvent = Event::factory()->create(['start_at' => now()->subDays(5)]);
    $oldCategory = Category::factory()->for($oldEvent)->create();
    $recentCategory = Category::factory()->for($recentEvent)->create();
    $oldRegistration = Registration::factory()->for($oldEvent)->for($oldCategory)->paid()->create();
    $recentRegistration = Registration::factory()->for($recentEvent)->for($recentCategory)->paid()->create();

    Storage::disk('local')->put('handover-proofs/old.jpg', 'old');
    Storage::disk('local')->put('handover-proofs/recent.jpg', 'recent');

    $oldHandover = $oldRegistration->handover()->create([
        'staff_id' => $oldRegistration->user_id,
        'desk' => 'Meja 1',
        'receiver_type' => 'self',
        'receiver_name' => $oldRegistration->participant_name,
        'proof_path' => 'handover-proofs/old.jpg',
        'handed_at' => now(),
    ]);
    $recentHandover = $recentRegistration->handover()->create([
        'staff_id' => $recentRegistration->user_id,
        'desk' => 'Meja 1',
        'receiver_type' => 'self',
        'receiver_name' => $recentRegistration->participant_name,
        'proof_path' => 'handover-proofs/recent.jpg',
        'handed_at' => now(),
    ]);

    $this->artisan('privacy:purge-proofs')
        ->expectsOutput('Purged 1 handover proof file(s).')
        ->assertSuccessful();

    Storage::disk('local')->assertMissing('handover-proofs/old.jpg');
    Storage::disk('local')->assertExists('handover-proofs/recent.jpg');

    expect($oldHandover->refresh()->proof_path)->toBeNull()
        ->and($recentHandover->refresh()->proof_path)->toBe('handover-proofs/recent.jpg');
});
