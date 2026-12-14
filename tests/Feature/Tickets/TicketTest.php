<?php

use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function makeTicketRegistration(array $attributes = []): Registration
{
    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create();

    return Registration::factory()
        ->for($event)
        ->for($category)
        ->paid()
        ->create(array_merge([
            'bib' => 'RUN-0001',
            'participant_name' => 'Pelari Tiket',
            'participant_email' => 'tiket@example.test',
        ], $attributes));
}

it('shows a signed qr code on the owner ticket', function () {
    $user = User::factory()->create();
    $registration = makeTicketRegistration(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('tickets.show', $registration))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tickets/show')
            ->where('registration.id', $registration->id)
            ->where('registration.bib', 'RUN-0001')
            ->where('registration.status', 'paid')
            ->where('registration.qr.payload', fn (string $payload) => str_starts_with($payload, 'PLR1:'.$registration->id.':'.$registration->event_id.':'))
            ->where('registration.qr.svg', fn (string $svg) => str_contains($svg, '<svg')));
});

it('does not show a qr code for an unpaid registration', function () {
    $user = User::factory()->create();
    $registration = makeTicketRegistration([
        'user_id' => $user->id,
        'status' => RegistrationStatus::Pending,
        'bib' => null,
    ]);

    $this->actingAs($user)
        ->get(route('tickets.show', $registration))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('registration.qr', null));
});

it('forbids other runners from viewing tickets and downloading pdfs', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $registration = makeTicketRegistration(['user_id' => $owner->id]);

    $this->actingAs($other)
        ->get(route('tickets.show', $registration))
        ->assertForbidden();

    $this->actingAs($other)
        ->get(route('tickets.pdf', $registration))
        ->assertForbidden();
});

it('downloads the owner e-ticket as a pdf', function () {
    $user = User::factory()->create();
    $registration = makeTicketRegistration(['user_id' => $user->id]);

    $response = $this->actingAs($user)
        ->get(route('tickets.pdf', $registration))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->getContent())->toStartWith('%PDF-');
});

it('prints the event schedule in the venue timezone on the e-ticket pdf', function (string $city, string $expected): void {
    $user = User::factory()->create();
    $registration = makeTicketRegistration(['user_id' => $user->id]);

    $registration->event->city->update(['name' => $city]);
    $registration->event->update(['start_at' => '2026-12-20 01:00:00']);

    $response = $this->actingAs($user)
        ->get(route('tickets.pdf', $registration))
        ->assertOk();

    expect($response->getContent())
        ->toContain('E-TICKET')
        ->toContain('NOMOR BIB')
        ->toContain('LUNAS')
        ->toContain('Tunjukkan QR ini kepada petugas')
        ->toContain($expected);
})->with([
    'WIB' => ['Jakarta', '20 Desember 2026, 08:00 WIB'],
    'WITA' => ['Makassar', '20 Desember 2026, 09:00 WITA'],
    'WIT' => ['Jayapura', '20 Desember 2026, 10:00 WIT'],
]);

it('downloads a calendar event for the ticket owner', function () {
    $user = User::factory()->create();
    $registration = makeTicketRegistration(['user_id' => $user->id]);

    $response = $this->actingAs($user)
        ->get(route('tickets.calendar', $registration))
        ->assertOk()
        ->assertHeader('content-type', 'text/calendar; charset=UTF-8');

    expect($response->getContent())
        ->toContain('BEGIN:VCALENDAR')
        ->toContain('SUMMARY:'.$registration->event->name)
        ->toContain('BIB '.$registration->bib);
});

it('lets the owner set a proxy and download a proxy letter', function () {
    $user = User::factory()->create();
    $registration = makeTicketRegistration(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('tickets.proxy-letter', $registration))
        ->assertNotFound();

    $this->actingAs($user)
        ->post(route('tickets.proxy', $registration), [
            'proxy_name' => 'Budi Perwakilan',
        ])
        ->assertRedirect();

    expect($registration->refresh()->proxy_name)->toBe('Budi Perwakilan');

    $response = $this->actingAs($user)
        ->get(route('tickets.proxy-letter', $registration))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->getContent())->toStartWith('%PDF-');
});

it('lists only the authenticated runner tickets', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    makeTicketRegistration(['user_id' => $user->id, 'bib' => 'RUN-0001']);
    makeTicketRegistration(['user_id' => $other->id, 'bib' => 'RUN-0002']);

    $this->actingAs($user)
        ->get(route('tickets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tickets/index')
            ->has('registrations.data', 1)
            ->where('registrations.data.0.bib', 'RUN-0001'));
});
