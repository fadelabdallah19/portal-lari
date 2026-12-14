<?php

use App\Enums\EventStatus;
use App\Enums\RacepackStatus;
use App\Enums\ReceiverType;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Mail\EventAnnouncementMail;
use App\Mail\EventReminder;
use App\Models\Category;
use App\Models\City;
use App\Models\Distance;
use App\Models\Event;
use App\Models\Handover;
use App\Models\JerseySize;
use App\Models\Organizer;
use App\Models\PriceTier;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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

it('updates a category and rejects duplicate names or bib prefixes', function () {
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer);
    $fiveK = Distance::factory()->create(['code' => '5K', 'km' => 5]);
    $tenK = Distance::factory()->create(['code' => '10K', 'km' => 10]);
    $category = Category::factory()->for($event)->create([
        'distance_id' => $fiveK->id,
        'name' => '5K Umum',
        'bib_prefix' => '5',
    ]);
    $other = Category::factory()->for($event)->create([
        'distance_id' => $tenK->id,
        'name' => '10K Umum',
        'bib_prefix' => '10',
    ]);

    $this->actingAs($organizer)
        ->patch(route('eo.categories.update', [$event, $category]), [
            'distance_id' => $tenK->id,
            'name' => '5K Pelajar',
            'bib_prefix' => '5P',
            'quota' => 75,
            'min_age' => 13,
            'cutoff_minutes' => 90,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $category->refresh();

    expect($category->name)->toBe('5K Pelajar')
        ->and($category->bib_prefix)->toBe('5P')
        ->and($category->distance_id)->toBe($tenK->id)
        ->and($category->quota)->toBe(75)
        ->and($category->min_age)->toBe(13)
        ->and($category->cutoff_minutes)->toBe(90);

    $this->actingAs($organizer)
        ->patch(route('eo.categories.update', [$event, $category]), [
            'distance_id' => $tenK->id,
            'name' => $other->name,
            'bib_prefix' => '5P',
            'quota' => 75,
            'min_age' => 13,
            'cutoff_minutes' => 90,
        ])
        ->assertSessionHasErrors('name');

    $this->actingAs($organizer)
        ->patch(route('eo.categories.update', [$event, $category]), [
            'distance_id' => $tenK->id,
            'name' => '5K Pelajar',
            'bib_prefix' => $other->bib_prefix,
            'quota' => 75,
            'min_age' => 13,
            'cutoff_minutes' => 90,
        ])
        ->assertSessionHasErrors('bib_prefix');

    expect($category->refresh()->name)->toBe('5K Pelajar');
});

it('submits an event for review once a category exists', function () {
    Storage::fake('local');
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer);

    $this->actingAs($organizer)
        ->patch(route('eo.events.update', $event), [
            'gpx_file' => UploadedFile::fake()->create('route.gpx', 10, 'application/gpx+xml'),
            'permit_file' => UploadedFile::fake()->create('permit.pdf', 10, 'application/pdf'),
            'medical_plan_file' => UploadedFile::fake()->create('medical.pdf', 10, 'application/pdf'),
        ])
        ->assertRedirect();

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
        'finish_time_seconds' => 3723,
        'finish_rank' => 7,
    ]);

    $response = $this->actingAs($organizer)
        ->get(route('eo.participants.export', $event))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect($response->getContent())
        ->toContain('BIB')
        ->toContain('Waktu Finis')
        ->toContain('Peringkat')
        ->toContain('EXP-0001')
        ->toContain('Peserta Export')
        ->toContain('01:02:03');
});

it('shows the organizer dashboard with aggregate stats and upcoming events', function () {
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer, [
        'name' => 'Dashboard Run',
        'status' => EventStatus::Published,
        'start_at' => now()->addWeek(),
    ]);
    $category = Category::factory()->for($event)->create();
    Registration::factory()->for($event)->for($category)->paid()->create([
        'price' => 150_000,
    ]);
    Registration::factory()->for($event)->for($category)->create([
        'price' => 100_000,
    ]);

    $this->actingAs($organizer)
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('eo/dashboard')
            ->where('stats.events', 1)
            ->where('stats.publishedEvents', 1)
            ->where('stats.paidRegistrations', 1)
            ->where('stats.pendingRegistrations', 1)
            ->where('stats.revenue', 150_000)
            ->has('upcomingEvents', 1)
            ->where('upcomingEvents.0.name', 'Dashboard Run')
            ->where('upcomingEvents.0.paidRegistrations', 1)
            ->where('upcomingEvents.0.pendingRegistrations', 1));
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

    Mail::assertQueued(EventReminder::class, 1);
});

it('exposes handover proof download data on the race pack dashboard', function () {
    Storage::fake('local');
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer);
    $category = Category::factory()->for($event)->create();
    $registration = Registration::factory()->for($event)->for($category)->paid()->create();
    $staff = User::factory()->create();
    $staff->forceFill(['role' => UserRole::Staff])->save();

    Storage::disk('local')->put('handover-proofs/proof.jpg', 'proof');

    $handover = Handover::query()->create([
        'registration_id' => $registration->id,
        'staff_id' => $staff->id,
        'desk' => 'Meja 1',
        'receiver_type' => ReceiverType::Self,
        'receiver_name' => $registration->participant_name,
        'proof_path' => 'handover-proofs/proof.jpg',
        'handed_at' => now(),
    ]);

    $this->actingAs($organizer)
        ->get(route('eo.racepack', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('registrations.0.handoverId', $handover->id)
            ->where('registrations.0.proofAvailable', true));

    $this->actingAs($organizer)
        ->get(route('eo.handovers.proof', [$event, $handover]))
        ->assertOk()
        ->assertDownload('proof.jpg');
});

it('tracks race pack preparation in order and leaves collection to RPC staff', function () {
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer);
    $category = Category::factory()->for($event)->create();
    $registration = Registration::factory()->for($event)->for($category)->paid()->create();

    $this->actingAs($organizer)
        ->patch(route('eo.racepack-status.update', [$event, $registration]), ['status' => 'ready'])
        ->assertUnprocessable();

    $this->actingAs($organizer)
        ->patch(route('eo.racepack-status.update', [$event, $registration]), ['status' => 'prepared'])
        ->assertRedirect();

    $this->actingAs($organizer)
        ->patch(route('eo.racepack-status.update', [$event, $registration]), ['status' => 'ready'])
        ->assertRedirect();

    expect($registration->refresh()->racepack_status)->toBe(RacepackStatus::Ready);
});

it('shows the admin review note on the organizer event page', function () {
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer, [
        'status' => EventStatus::Revision,
        'review_note' => 'Mohon lengkapi rute dan kuota.',
    ]);

    $this->actingAs($organizer)
        ->get(route('eo.events.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('eo/events/show')
            ->where('event.reviewNote', 'Mohon lengkapi rute dan kuota.'));
});

it('forbids runners from entering the organizer panel', function () {
    $runner = User::factory()->create();

    $this->actingAs($runner)
        ->get(route('eo.dashboard'))
        ->assertForbidden();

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

it('queues announcements to paid participants', function () {
    Mail::fake();
    ['organizer' => $organizer] = makeVerifiedOrganizer();
    $event = makeOrganizerEvent($organizer);
    $category = Category::factory()->for($event)->create();
    Registration::factory()->for($event)->for($category)->paid()->create([
        'participant_email' => 'peserta@example.test',
    ]);
    Registration::factory()->for($event)->for($category)->create([
        'participant_email' => 'pending@example.test',
    ]);

    $this->actingAs($organizer)
        ->post(route('eo.announcements.store', $event), [
            'subject' => 'Info race pack',
            'message' => 'Race pack dapat diambil H-1.',
        ])
        ->assertRedirect();

    Mail::assertQueued(
        EventAnnouncementMail::class,
        fn (EventAnnouncementMail $mail): bool => $mail->eventName === $event->name
            && $mail->hasTo('peserta@example.test'),
    );
    Mail::assertNotQueued(
        EventAnnouncementMail::class,
        fn (EventAnnouncementMail $mail): bool => $mail->hasTo('pending@example.test'),
    );

    $this->assertDatabaseHas('event_announcements', [
        'event_id' => $event->id,
        'subject' => 'Info race pack',
        'recipient_count' => 1,
    ]);
});
