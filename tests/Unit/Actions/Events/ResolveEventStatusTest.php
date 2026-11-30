<?php

use App\Actions\Events\ResolveEventStatus;
use App\Enums\EventCatalogStatus;
use App\Enums\EventStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\PriceTier;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-06-01 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * @param  array<string, mixed>  $eventAttributes
 * @param  array<int, array<string, mixed>>  $priceTierAttributes
 */
function eventForCatalogStatus(array $eventAttributes = [], array $priceTierAttributes = []): Event
{
    $event = new Event(array_merge([
        'name' => 'Test Event',
        'start_at' => now()->addMonth(),
        'registration_close' => now()->addWeek(),
        'status' => EventStatus::Published,
    ], $eventAttributes));

    $category = new Category(['quota' => 100]);
    $category->setRelation(
        'priceTiers',
        collect($priceTierAttributes)
            ->map(fn (array $attributes) => new PriceTier($attributes))
            ->values(),
    );
    $event->setRelation('categories', collect([$category]));

    return $event;
}

/**
 * @return array<string, mixed>
 */
function activeNormalTier(): array
{
    return [
        'label' => 'normal',
        'price' => 250_000,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
    ];
}

it('marks an event as finished when the start date has passed', function () {
    $event = eventForCatalogStatus([
        'start_at' => now()->subDay(),
    ]);

    expect((new ResolveEventStatus)->handle($event, 10))
        ->toBe(EventCatalogStatus::Finished);
});

it('marks an event as closed when the registration deadline has passed', function () {
    $event = eventForCatalogStatus([
        'registration_close' => now()->subDay(),
    ], [activeNormalTier()]);

    expect((new ResolveEventStatus)->handle($event, 10))
        ->toBe(EventCatalogStatus::Closed);
});

it('marks an event as sold out when no quota remains', function () {
    $event = eventForCatalogStatus([], [activeNormalTier()]);

    expect((new ResolveEventStatus)->handle($event, 0))
        ->toBe(EventCatalogStatus::SoldOut);
});

it('marks an event as coming soon when its price tiers have not started', function () {
    $event = eventForCatalogStatus([], [[
        'label' => 'normal',
        'price' => 250_000,
        'starts_on' => now()->addDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
    ]]);

    expect((new ResolveEventStatus)->handle($event, 10))
        ->toBe(EventCatalogStatus::ComingSoon);
});

it('marks an event as early bird when an early bird tier is active', function () {
    $event = eventForCatalogStatus([], [[
        'label' => 'early_bird',
        'price' => 200_000,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addWeek()->toDateString(),
    ]]);

    expect((new ResolveEventStatus)->handle($event, 10))
        ->toBe(EventCatalogStatus::EarlyBird);
});

it('marks an event as open when a normal tier is active', function () {
    $event = eventForCatalogStatus([], [activeNormalTier()]);

    expect((new ResolveEventStatus)->handle($event, 10))
        ->toBe(EventCatalogStatus::Open);
});

it('marks an event without price tiers as coming soon', function () {
    $event = eventForCatalogStatus();

    expect((new ResolveEventStatus)->handle($event, 10))
        ->toBe(EventCatalogStatus::ComingSoon);
});

it('marks an event as closed when every price tier has expired', function () {
    $event = eventForCatalogStatus([], [[
        'label' => 'normal',
        'price' => 250_000,
        'starts_on' => now()->subMonth()->toDateString(),
        'ends_on' => now()->subDay()->toDateString(),
    ]]);

    expect((new ResolveEventStatus)->handle($event, 10))
        ->toBe(EventCatalogStatus::Closed);
});
