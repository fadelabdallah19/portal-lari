<?php

use App\Enums\OrganizerStatus;
use App\Enums\UserRole;
use App\Models\City;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array<string, UploadedFile> */
function organizerApplicationDocuments(): array
{
    return [
        'community_document' => UploadedFile::fake()->create('community.pdf', 100, 'application/pdf'),
        'tax_document' => UploadedFile::fake()->create('npwp.pdf', 100, 'application/pdf'),
        'identity_document' => UploadedFile::fake()->create('identity.pdf', 100, 'application/pdf'),
    ];
}

it('shows the organizer application form to a runner', function () {
    $runner = User::factory()->create();

    $this->actingAs($runner)
        ->get(route('organizer.apply'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizer/apply'));
});

it('creates a pending organizer profile and promotes the runner', function () {
    Storage::fake('local');
    $runner = User::factory()->create();

    $this->actingAs($runner)
        ->post(route('organizer.apply.store'), [
            'name' => 'Komunitas Lari Baru',
            'document_url' => 'https://example.test/proposal.pdf',
            ...organizerApplicationDocuments(),
        ])
        ->assertRedirect(route('eo.events.index'));

    $organizer = Organizer::query()->where('user_id', $runner->id)->firstOrFail();

    expect($organizer->name)->toBe('Komunitas Lari Baru')
        ->and($organizer->status)->toBe(OrganizerStatus::Pending)
        ->and($organizer->documents)->toHaveCount(4)
        ->and($runner->refresh()->role)->toBe(UserRole::Organizer);

    foreach (array_slice($organizer->documents, 0, 3) as $document) {
        Storage::disk('local')->assertExists($document['path']);
    }

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'organizer.applied',
        'user_id' => $runner->id,
    ]);
});

it('rejects non-http document links', function () {
    $runner = User::factory()->create();

    $this->actingAs($runner)
        ->post(route('organizer.apply.store'), [
            'name' => 'Komunitas Lari',
            'document_url' => 'javascript:alert(1)',
            ...organizerApplicationDocuments(),
        ])
        ->assertSessionHasErrors('document_url');

    expect(Organizer::query()->where('user_id', $runner->id)->exists())->toBeFalse()
        ->and($runner->refresh()->role)->toBe(UserRole::Runner);
});

it('does not create a second organizer profile for the same user', function () {
    Storage::fake('local');
    $runner = User::factory()->create();
    $organizer = Organizer::factory()->for($runner)->pending()->create();

    $this->actingAs($runner)
        ->get(route('organizer.apply'))
        ->assertRedirect(route('eo.events.index'));

    $this->actingAs($runner)
        ->post(route('organizer.apply.store'), [
            'name' => 'Duplicate Organizer',
            ...organizerApplicationDocuments(),
        ])
        ->assertRedirect(route('eo.events.index'));

    expect(Organizer::query()->where('user_id', $runner->id)->count())->toBe(1)
        ->and($organizer->refresh()->name)->not->toBe('Duplicate Organizer');
});

it('forbids admins and staff from applying as organizers', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();
    $staff = User::factory()->create();
    $staff->forceFill(['role' => UserRole::Staff])->save();

    $this->actingAs($admin)->get(route('organizer.apply'))->assertForbidden();
    $this->actingAs($staff)->get(route('organizer.apply'))->assertForbidden();
});

it('lets an approved organizer create an event after applying', function () {
    $runner = User::factory()->create();

    $this->actingAs($runner)
        ->post(route('organizer.apply.store'), ['name' => 'Run ID Baru', ...organizerApplicationDocuments()])
        ->assertRedirect(route('eo.events.index'));

    $organizer = Organizer::query()->where('user_id', $runner->id)->firstOrFail();

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $this->actingAs($admin)
        ->patch(route('admin.organizers.update', $organizer), [
            'status' => 'verified',
        ])
        ->assertRedirect();

    $this->actingAs($runner->refresh())
        ->post(route('eo.events.store'), [
            'name' => 'Event Perdana',
            'city_id' => City::factory()->create()->id,
            'start_at' => now()->addMonth()->toDateTimeString(),
            'registration_close' => now()->addWeeks(2)->toDateString(),
            'venue' => 'Lapangan Utama',
        ])
        ->assertRedirect();

    expect(Event::query()->where('name', 'Event Perdana')->exists())->toBeTrue();
});
