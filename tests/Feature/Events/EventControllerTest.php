<?php

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\City;
use App\Models\Distance;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\PriceTier;
use App\Models\RacepackItem;
use App\Models\Registration;
use App\Models\RpcSlot;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use League\Flysystem\UnableToCheckFileExistence;
use Mockery;

/**
 * @param  array<string, mixed>  $eventAttributes
 * @param  array<string, mixed>  $categoryAttributes
 * @return array{event: Event, category: Category}
 */
function createCatalogEvent(array $eventAttributes = [], array $categoryAttributes = []): array
{
    $event = Event::factory()->create($eventAttributes);
    $category = Category::factory()->for($event)->create($categoryAttributes);
    PriceTier::factory()->for($category)->create();

    return ['event' => $event, 'category' => $category];
}

test('directory only lists published events from verified organizers', function () {
    $verifiedOrganizer = Organizer::factory()->create();
    $pendingOrganizer = Organizer::factory()->pending()->create();

    ['event' => $visibleEvent] = createCatalogEvent([
        'organizer_id' => $verifiedOrganizer->id,
        'name' => 'Visible Event',
    ]);

    createCatalogEvent([
        'organizer_id' => $verifiedOrganizer->id,
        'name' => 'Draft Event',
        'status' => EventStatus::Draft,
        'published_at' => null,
    ]);

    createCatalogEvent([
        'organizer_id' => $pendingOrganizer->id,
        'name' => 'Pending Organizer Event',
    ]);

    $this->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('events/index')
            ->has('events.data', 1)
            ->where('events.data.0.slug', $visibleEvent->slug)
            ->where('events.data.0.name', 'Visible Event')
            ->where('events.data.0.status.value', 'open')
        );
});

test('directory searches event and organizer names', function () {
    $runId = Organizer::factory()->create(['name' => 'Run ID Community']);
    $otherOrganizer = Organizer::factory()->create(['name' => 'Bandung Runners']);

    ['event' => $jakartaEvent] = createCatalogEvent([
        'organizer_id' => $runId->id,
        'name' => 'Jakarta City Run',
    ]);

    createCatalogEvent([
        'organizer_id' => $otherOrganizer->id,
        'name' => 'Bandung Night Run',
    ]);

    $this->get(route('events.index', ['q' => 'Jakarta']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events.data', 1)
            ->where('events.data.0.slug', $jakartaEvent->slug)
        );

    $this->get(route('events.index', ['q' => 'Run ID']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events.data', 1)
            ->where('events.data.0.slug', $jakartaEvent->slug)
        );
});

test('directory filters events by city', function () {
    $jakarta = City::factory()->create(['name' => 'Jakarta']);
    $bandung = City::factory()->create(['name' => 'Bandung']);

    ['event' => $jakartaEvent] = createCatalogEvent(['city_id' => $jakarta->id]);
    createCatalogEvent(['city_id' => $bandung->id]);

    $this->get(route('events.index', ['city' => 'Jakarta']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events.data', 1)
            ->where('events.data.0.slug', $jakartaEvent->slug)
        );
});

test('directory filters events by month', function () {
    ['event' => $januaryEvent] = createCatalogEvent([
        'start_at' => Carbon::parse('2027-01-15 06:00:00'),
        'registration_close' => '2027-01-01',
    ]);

    createCatalogEvent([
        'start_at' => Carbon::parse('2027-02-15 06:00:00'),
        'registration_close' => '2027-02-01',
    ]);

    $this->get(route('events.index', ['month' => '2027-01']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events.data', 1)
            ->where('events.data.0.slug', $januaryEvent->slug)
        );
});

test('directory filters events by distance', function () {
    $tenK = Distance::factory()->create(['code' => '10K', 'km' => 10]);
    $fiveK = Distance::factory()->create(['code' => '5K', 'km' => 5]);

    ['event' => $tenKEvent] = createCatalogEvent([], ['distance_id' => $tenK->id]);
    createCatalogEvent([], ['distance_id' => $fiveK->id]);

    $this->get(route('events.index', ['distance' => '10K']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events.data', 1)
            ->where('events.data.0.slug', $tenKEvent->slug)
        );
});

test('directory combines search city and distance filters', function () {
    $jakarta = City::factory()->create(['name' => 'Jakarta']);
    $tenK = Distance::factory()->create(['code' => '10K', 'km' => 10]);
    $fiveK = Distance::factory()->create(['code' => '5K', 'km' => 5]);

    ['event' => $matchingEvent] = createCatalogEvent([
        'city_id' => $jakarta->id,
        'name' => 'Jakarta 10K',
    ], [
        'distance_id' => $tenK->id,
    ]);

    createCatalogEvent([
        'city_id' => $jakarta->id,
        'name' => 'Jakarta 5K',
    ], [
        'distance_id' => $fiveK->id,
    ]);

    $this->get(route('events.index', [
        'q' => 'Jakarta',
        'city' => 'Jakarta',
        'distance' => '10K',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events.data', 1)
            ->where('events.data.0.slug', $matchingEvent->slug)
        );
});

test('directory caches event cards briefly before refreshing', function () {
    createCatalogEvent(['name' => 'First Event']);

    $this->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events.data', 1)
            ->where('events.data.0.name', 'First Event')
        );

    createCatalogEvent(['name' => 'Second Event']);

    $this->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events.data', 1)
            ->where('events.data.0.name', 'First Event')
        );

    $this->travel(61)->seconds();

    $this->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events.data', 2)
        );
});

test('event detail exposes categories price tiers race pack and rpc slots', function () {
    $event = Event::factory()->create(['name' => 'Detail Event']);
    $category = Category::factory()->for($event)->create([
        'quota' => 5,
        'min_age' => 18,
        'cutoff_minutes' => 240,
    ]);

    PriceTier::factory()->for($category)->create([
        'label' => 'normal',
        'price' => 250_000,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
    ]);

    RacepackItem::factory()->for($category)->create(['name' => 'Jersey']);
    RpcSlot::factory()->for($event)->create(['capacity' => 20]);

    Registration::factory()->for($event)->for($category)->paid()->create();
    Registration::factory()->for($event)->for($category)->cancelled()->create();

    $this->get(route('events.show', $event->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('events/show')
            ->where('event.slug', $event->slug)
            ->where('event.isInternal', false)
            ->where('event.status.value', 'open')
            ->where('event.startingPrice', 250_000)
            ->where('event.totalQuota', 5)
            ->where('event.remainingQuota', 4)
            ->where('event.categories.0.remainingQuota', 4)
            ->where('event.categories.0.minAge', 18)
            ->where('event.categories.0.priceTiers.0.price', 250_000)
            ->where('event.categories.0.priceTiers.0.isActive', true)
            ->where('event.categories.0.priceTiers.0.isUpcoming', false)
            ->where('event.categories.0.priceTiers.0.isEnded', false)
            ->where('event.categories.0.racepackItems.0', 'Jersey')
            ->where('event.rpcSlots.0.capacity', 20)
            ->where('event.rpcSlots.0.remainingCapacity', 20)
        );
});

test('event detail marks internal accounts in the event payload', function (UserRole $role) {
    $event = Event::factory()->create();
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();

    $this->actingAs($user)
        ->get(route('events.show', $event->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('event.isInternal', true)
        );
})->with([
    UserRole::Organizer,
    UserRole::Staff,
    UserRole::Admin,
]);

test('event detail caches parsed route coordinates from storage', function () {
    $path = 'event-documents/1/route.xml';
    $event = Event::factory()->create(['gpx_path' => $path]);
    $gpx = <<<'GPX'
<?xml version="1.0" encoding="UTF-8"?>
<gpx><trk><trkseg><trkpt lat="-6.2" lon="106.8"/><trkpt lat="-6.3" lon="106.9"/></trkseg></trk></gpx>
GPX;

    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('exists')->once()->with($path)->andReturnTrue();
    $disk->shouldReceive('get')->once()->with($path)->andReturn($gpx);
    Storage::shouldReceive('disk')->once()->andReturn($disk);

    $assertRouteCoordinates = function () use ($event): void {
        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('event.routeCoordinates', 2)
                ->where('event.routeCoordinates.0.latitude', -6.2)
                ->where('event.routeCoordinates.0.longitude', 106.8)
                ->where('event.routeCoordinates.1.latitude', -6.3)
                ->where('event.routeCoordinates.1.longitude', 106.9)
            );
    };

    $assertRouteCoordinates();
    $assertRouteCoordinates();
});

test('event detail still renders when route storage is unavailable', function () {
    $path = 'event-documents/1/route.xml';
    $event = Event::factory()->create(['gpx_path' => $path]);

    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('exists')
        ->once()
        ->with($path)
        ->andThrow(UnableToCheckFileExistence::forLocation($path));

    Storage::shouldReceive('disk')->once()->andReturn($disk);

    $this->get(route('events.show', $event->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('event.routeCoordinates', [])
        );
});

test('route file returns 404 when route storage is unavailable', function () {
    $path = 'event-documents/1/route.xml';
    $event = Event::factory()->create(['gpx_path' => $path]);

    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('exists')
        ->once()
        ->with($path)
        ->andThrow(UnableToCheckFileExistence::forLocation($path));

    Storage::shouldReceive('disk')->once()->andReturn($disk);

    $this->get(route('events.route-file', $event->slug))->assertNotFound();
});

test('event detail returns 404 for events that are not publicly visible', function () {
    $draftEvent = Event::factory()->draft()->create();
    $pendingOrganizer = Organizer::factory()->pending()->create();
    $pendingOrganizerEvent = Event::factory()->for($pendingOrganizer)->create();

    $this->get(route('events.show', $draftEvent->slug))->assertNotFound();
    $this->get(route('events.show', $pendingOrganizerEvent->slug))->assertNotFound();
});
