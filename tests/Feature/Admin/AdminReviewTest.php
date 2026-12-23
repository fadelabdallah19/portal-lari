<?php

use App\Enums\EventStatus;
use App\Enums\OrganizerStatus;
use App\Enums\UserRole;
use App\Mail\ReviewStatusMail;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function makeAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    return $admin;
}

it('shows organizer, event, and payment stats plus pending reviews on the admin dashboard', function () {
    $admin = makeAdmin();
    Organizer::factory()->pending()->create();
    $event = Event::factory()->submitted()->create();
    $category = Category::factory()->for($event)->create();

    Registration::factory()
        ->for($event)
        ->for($category)
        ->paid()
        ->create(['price' => 150_000]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('stats.pendingOrganizers', 1)
            ->where('stats.pendingEvents', 1)
            ->where('stats.paidRegistrations', 1)
            ->where('stats.revenue', 150_000)
            ->missing('stats.paidOrders')
            ->has('pendingOrganizers', 1)
            ->has('pendingEvents', 1));
});

it('verifies an organizer and records an audit log', function () {
    $admin = makeAdmin();
    $organizer = Organizer::factory()->pending()->create();

    $this->actingAs($admin)
        ->patch(route('admin.organizers.update', $organizer), [
            'status' => 'verified',
            'review_note' => 'Dokumen lengkap.',
        ])
        ->assertRedirect();

    expect($organizer->refresh()->status)->toBe(OrganizerStatus::Verified)
        ->and($organizer->verified_at)->not->toBeNull()
        ->and($organizer->review_note)->toBe('Dokumen lengkap.');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'organizer.reviewed',
        'user_id' => $admin->id,
    ]);
});

it('publishes an event and sets the publication timestamp', function () {
    $admin = makeAdmin();
    $event = Event::factory()->submitted()->create();

    $this->actingAs($admin)
        ->patch(route('admin.events.update', $event), [
            'status' => 'published',
            'review_note' => 'Siap tayang.',
        ])
        ->assertRedirect();

    expect($event->refresh()->status)->toBe(EventStatus::Published)
        ->and($event->published_at)->not->toBeNull()
        ->and($event->review_note)->toBe('Siap tayang.');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'event.reviewed',
        'user_id' => $admin->id,
    ]);
});

it('filters the admin event list by status', function () {
    $admin = makeAdmin();
    Event::factory()->submitted()->create(['name' => 'Event Submitted']);
    Event::factory()->draft()->create(['name' => 'Event Draft']);

    $this->actingAs($admin)
        ->get(route('admin.events.index', ['status' => 'submitted']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/events/index')
            ->has('events.data', 1)
            ->where('events.data.0.name', 'Event Submitted')
            ->where('filters.status', 'submitted'));
});

it('lists organizers for review', function () {
    $admin = makeAdmin();
    Organizer::factory()->pending()->create([
        'name' => 'Komunitas Lari',
        'documents' => ['https://example.test/proposal.pdf'],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.organizers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/organizers/index')
            ->has('organizers.data', 1)
            ->where('organizers.data.0.name', 'Komunitas Lari')
            ->where('organizers.data.0.status', 'pending')
            ->where('organizers.data.0.documents', [[
                'label' => 'https://example.test/proposal.pdf',
                'url' => 'https://example.test/proposal.pdf',
            ]]));
});

it('downloads organizer documents from the configured filesystem disk', function () {
    Storage::fake('s3');
    config(['filesystems.default' => 's3']);
    Storage::disk('s3')->put('organizer-documents/npwp.pdf', 'document-content');

    $admin = makeAdmin();
    $organizer = Organizer::factory()->pending()->create([
        'documents' => [
            ['label' => 'NPWP', 'path' => 'organizer-documents/npwp.pdf'],
        ],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.organizers.documents.show', [$organizer, 0]))
        ->assertOk()
        ->assertDownload('NPWP.pdf');
});

it('forbids non-admin users from the admin panel', function () {
    $runner = User::factory()->create();
    $organizer = User::factory()->create();
    $organizer->forceFill(['role' => UserRole::Organizer])->save();

    $this->actingAs($runner)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($organizer)->get(route('admin.organizers.index'))->assertForbidden();
});

it('queues review status emails when reviewing an event', function () {
    Mail::fake();
    $admin = makeAdmin();
    $event = Event::factory()->submitted()->create(['name' => 'Event Review Mail']);

    $this->actingAs($admin)
        ->patch(route('admin.events.update', $event), [
            'status' => 'published',
            'review_note' => 'Silakan tayang.',
        ])
        ->assertRedirect();

    Mail::assertQueued(
        ReviewStatusMail::class,
        fn (ReviewStatusMail $mail): bool => $mail->reviewableType === 'event'
            && $mail->reviewableName === 'Event Review Mail',
    );
});

it('rejects an organizer, downgrades them to runner, and allows reapplication', function () {
    Mail::fake();
    $admin = makeAdmin();
    $organizer = Organizer::factory()->pending()->create([
        'name' => 'Komunitas Ditolak',
    ]);
    $user = $organizer->user;

    $this->actingAs($admin)
        ->patch(route('admin.organizers.update', $organizer), [
            'status' => 'rejected',
            'review_note' => 'Dokumen tidak valid.',
        ])
        ->assertRedirect();

    expect($organizer->refresh()->status)->toBe(OrganizerStatus::Rejected)
        ->and($user->refresh()->role)->toBe(UserRole::Runner);

    Mail::assertQueued(
        ReviewStatusMail::class,
        fn (ReviewStatusMail $mail): bool => $mail->reviewableType === 'organizer'
            && $mail->statusLabel === 'Ditolak',
    );

    $this->actingAs($user)
        ->get(route('organizer.apply'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizer/apply')
            ->where('organizer.status', 'rejected')
            ->where('organizer.reviewNote', 'Dokumen tidak valid.'));
});

it('lists and filters audit logs for admins', function () {
    $admin = makeAdmin();
    AuditLog::query()->create([
        'user_id' => $admin->id,
        'action' => 'event.reviewed',
        'subject_type' => Event::class,
        'subject_id' => 10,
        'meta' => ['status' => 'published'],
        'ip_address' => '127.0.0.1',
    ]);
    AuditLog::query()->create([
        'user_id' => $admin->id,
        'action' => 'order.refunded',
        'subject_type' => null,
        'subject_id' => null,
        'meta' => [],
        'ip_address' => '127.0.0.2',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/audit-logs')
            ->has('logs.data', 2)
            ->has('actions', 2));

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['action' => 'order.refunded']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'order.refunded')
            ->where('filters.action', 'order.refunded'));
});

it('queues review status email when an organizer is verified', function () {
    Mail::fake();
    $admin = makeAdmin();
    $organizer = Organizer::factory()->pending()->create();

    $this->actingAs($admin)
        ->patch(route('admin.organizers.update', $organizer), [
            'status' => 'verified',
        ])
        ->assertRedirect();

    Mail::assertQueued(
        ReviewStatusMail::class,
        fn (ReviewStatusMail $mail): bool => $mail->reviewableType === 'organizer'
            && $mail->statusLabel === 'Terverifikasi',
    );
});
