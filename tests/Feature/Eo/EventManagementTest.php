<?php

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Mail\EventReminder;
use App\Models\Category;
use App\Models\City;
use App\Models\Distance;
use App\Models\Event;
use App\Models\JerseySize;
use App\Models\Organizer;
use App\Models\PriceTier;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{organizer: User, organizerProfile: Organizer}
 */
function makeVerifiedOrganizer(): array
{
    $organizer = User::factory()->create();
    $organizer->forceFill(['role' => UserRole::Organizer])->save();
    $organizerProfile = Organizer::factory()->for($organizer)->create();

    return compact('organizer', 'organizerProfile');
}

function makeOrganizerEvent(User $organizer, array $attributes = []): Event
{
    return Event::factory()
        ->for($organizer->organizer)
        ->draft()
        ->create($attributes);
}

it('lets a verified organizer create a draft event', function () {
    ['organizer' => $organizer] = makeVerifiedOrganizer();

    $response = $this->actingAs($organizer)->post(route('eo.events.store'), [
        'name' => 'Bandung Night Run',
        'description' => 'Lari malam di Bandung.',
        'city_id' => City::factory()->create()->id,
        'start_at' => now()->addMonth()->toDateTimeString(),
        'registration_close' => now()->addWeeks(2)->toDateString(),
        'venue' => 'Alun-alun Bandung',
        'gpx_path' => null,
    ]);

    $event = Event::query()->where('name', 'Bandung Night Run')->firstOrFail();

    $response->assertRedirect(route('eo.events.show', $event));

    expect($event->status)->toBe(EventStatus::Draft)
        ->and($event->organizer_id)->toBe($organizer->organizer->id)
        ->and($event->slug)->toBe('bandung-night-run')
        ->and($event->qr_secret)->not->toBeEmpty();
});

it('lets an organizer configure categories, prices, promos, rpc, staff, and jersey stock', function () {
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer);
    $distance = Distance::factory()->create(['code' => '10K', 'km' => 10]);
    JerseySize::factory()->create(['size' => 'M']);
    JerseySize::factory()->create(['size' => 'L']);
    $staff = User::factory()->create();
    $staff->forceFill(['role' => UserRole::Staff])->save();

    $this->actingAs($organizer)
        ->post(route('eo.categories.store', $event), [
            'distance_id' => $distance->id,
            'name' => '10K Umum',
            'bib_prefix' => '10',
            'quota' => 100,
            'min_age' => 17,
            'cutoff_minutes' => 180,
        ])
        ->assertRedirect();

    $category = Category::query()->where('event_id', $event->id)->firstOrFail();

    $this->actingAs($organizer)
        ->post(route('eo.price-tiers.store', [$event, $category]), [
            'label' => 'early_bird',
            'price' => 175_000,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addMonth()->toDateString(),
        ])
        ->assertRedirect();

    $this->actingAs($organizer)
        ->post(route('eo.promo-codes.store', $event), [
            'code' => 'hemat10',
            'type' => 'percent',
            'value' => 10,
            'max_use' => 5,
        ])
        ->assertRedirect();

    $this->actingAs($organizer)
        ->post(route('eo.rpc-slots.store', $event), [
            'start_at' => now()->addMonth()->setTime(9, 0)->toDateTimeString(),
            'end_at' => now()->addMonth()->setTime(17, 0)->toDateTimeString(),
            'location' => 'Gedung RPC',
            'capacity' => 50,
        ])
        ->assertRedirect();

    $this->actingAs($organizer)
        ->post(route('eo.staff.store', $event), [
            'user_id' => $staff->id,
            'desk' => 'Meja 1',
        ])
        ->assertRedirect();

    $this->actingAs($organizer)
        ->patch(route('eo.jersey-stocks.update', $event), [
            'stocks' => [
                ['size' => 'M', 'prepared' => 25],
                ['size' => 'L', 'prepared' => 15],
            ],
        ])
        ->assertRedirect();

    expect(PriceTier::query()->where('category_id', $category->id)->count())->toBe(1)
        ->and($event->promoCodes()->first()->code)->toBe('HEMAT10')
        ->and($event->rpcSlots()->count())->toBe(1)
        ->and($event->staffAssignments()->count())->toBe(1)
        ->and($event->jerseyStocks()->where('size', 'M')->first()->prepared)->toBe(25);
});

it('submits an event for review once a category exists', function () {
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer);

    $this->actingAs($organizer)
        ->post(route('eo.events.submit', $event))
        ->assertSessionHasErrors('event');

    $distance = Distance::factory()->create();
    $event->categories()->create([
        'distance_id' => $distance->id,
        'name' => '5K',
        'bib_prefix' => '5',
        'quota' => 50,
        'min_age' => 15,
    ]);

    $this->actingAs($organizer)
        ->post(route('eo.events.submit', $event))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($event->refresh()->status)->toBe(EventStatus::Submitted);
});

it('exports paid participants as csv', function () {
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer);
    $category = Category::factory()->for($event)->create();
    Registration::factory()->for($event)->for($category)->paid()->create([
        'bib' => 'EXP-0001',
        'participant_name' => 'Peserta Export',
        'participant_email' => 'export@example.test',
    ]);

    $response = $this->actingAs($organizer)
        ->get(route('eo.participants.export', $event))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect($response->getContent())
        ->toContain('BIB')
        ->toContain('EXP-0001')
        ->toContain('Peserta Export');
});

it('shows the race pack dashboard and sends reminders', function () {
    Mail::fake();
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer);
    $category = Category::factory()->for($event)->create();
    $registration = Registration::factory()->for($event)->for($category)->paid()->create([
        'bib' => 'RPC-0009',
        'status' => RegistrationStatus::Paid,
    ]);

    $this->actingAs($organizer)
        ->get(route('eo.racepack', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('eo/events/racepack')
            ->where('stats.total', 1)
            ->where('stats.handedOver', 0));

    $this->actingAs($organizer)
        ->post(route('eo.reminders', $event))
        ->assertRedirect();

    Mail::assertSent(EventReminder::class, 1);
});

it('forbids runners from entering the organizer panel', function () {
    $runner = User::factory()->create();

    $this->actingAs($runner)
        ->get(route('eo.events.index'))
        ->assertForbidden();
});

it('forbids an organizer from viewing another organizer event', function () {
    ['organizer' => $first] = makeVerifiedOrganizer();
    ['organizer' => $second] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($first);

    $this->actingAs($second)
        ->get(route('eo.events.show', $event))
        ->assertForbidden();
});

it('forbids unverified organizers from creating events', function () {
    $organizer = User::factory()->create();
    $organizer->forceFill(['role' => UserRole::Organizer])->save();
    Organizer::factory()->for($organizer)->pending()->create();

    $this->actingAs($organizer)
        ->post(route('eo.events.store'), [
            'name' => 'Belum Verified Run',
            'city_id' => City::factory()->create()->id,
            'start_at' => now()->addMonth()->toDateTimeString(),
            'registration_close' => now()->addWeeks(2)->toDateString(),
            'venue' => 'Lapangan',
        ])
        ->assertForbidden();
});
