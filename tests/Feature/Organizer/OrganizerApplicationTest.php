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

it('stores organizer documents on the configured default filesystem disk', function () {
    Storage::fake('s3');
    config(['filesystems.default' => 's3']);

    $runner = User::factory()->create();

    $this->actingAs($runner)
        ->post(route('organizer.apply.store'), [
            'name' => 'Komunitas Lari Cloud',
            ...organizerApplicationDocuments(),
        ])
        ->assertRedirect(route('eo.events.index'));

    $organizer = Organizer::query()->where('user_id', $runner->id)->firstOrFail();

    foreach (array_slice($organizer->documents, 0, 3) as $document) {
        Storage::disk('s3')->assertExists($document['path']);
    }
});

it('lets an organizer with revision status update and resubmit the application', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Organizer])->save();
    $organizer = Organizer::factory()->for($user)->create([
        'name' => 'Komunitas Lama',
        'status' => OrganizerStatus::Revision,
        'review_note' => 'NPWP kurang jelas.',
        'documents' => [
            ['label' => 'SK/akta komunitas', 'path' => 'organizer-documents/community.pdf'],
            ['label' => 'NPWP', 'path' => 'organizer-documents/tax.pdf'],
            ['label' => 'KTP penanggung jawab', 'path' => 'organizer-documents/identity.pdf'],
        ],
    ]);

    foreach (['community.pdf', 'tax.pdf', 'identity.pdf'] as $file) {
        Storage::disk('local')->put('organizer-documents/'.$file, 'old');
    }

    $this->actingAs($user)
        ->get(route('organizer.apply'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizer/apply')
            ->where('organizer.name', 'Komunitas Lama')
            ->where('organizer.status', 'revision')
            ->where('organizer.reviewNote', 'NPWP kurang jelas.'));

    $this->actingAs($user)
        ->post(route('organizer.apply.store'), [
            'name' => 'Komunitas Baru',
            'document_url' => 'https://example.test/proposal-baru.pdf',
            'tax_document' => UploadedFile::fake()->create('npwp-baru.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect(route('eo.events.index'));

    $organizer->refresh();
    $documents = collect($organizer->documents);
    $taxDocument = $documents->firstWhere('label', 'NPWP');

    expect($organizer->name)->toBe('Komunitas Baru')
        ->and($organizer->status)->toBe(OrganizerStatus::Pending)
        ->and($organizer->review_note)->toBeNull()
        ->and($organizer->verified_at)->toBeNull()
        ->and($organizer->documents)->toHaveCount(4)
        ->and($documents->firstWhere('label', 'SK/akta komunitas')['path'])->toBe('organizer-documents/community.pdf')
        ->and($taxDocument['path'])->not->toBe('organizer-documents/tax.pdf')
        ->and($documents->firstWhere('label', 'Dokumen tambahan')['url'])->toBe('https://example.test/proposal-baru.pdf');

    Storage::disk('local')->assertMissing('organizer-documents/tax.pdf');
    Storage::disk('local')->assertExists($taxDocument['path']);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'organizer.resubmitted',
        'user_id' => $user->id,
    ]);
});

it('rejects non-http document links', function () {
    Storage::fake('local');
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
    Storage::fake('local');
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
