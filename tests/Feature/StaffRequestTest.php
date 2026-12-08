<?php

use App\Enums\StaffRequestStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{organizer: User, organizerProfile: Organizer}
 */
function makeStaffRequestOrganizer(): array
{
    $organizer = User::factory()->create();
    $organizer->forceFill(['role' => UserRole::Organizer])->save();
    $organizerProfile = Organizer::factory()->for($organizer)->create();

    return compact('organizer', 'organizerProfile');
}

function makeStaffRequestAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    return $admin;
}

it('lets an organizer request a new staff account for their event', function () {
    ['organizer' => $organizer] = makeStaffRequestOrganizer();
    $event = Event::factory()->for($organizer->organizer)->create();

    $this->actingAs($organizer)
        ->post(route('eo.staff-requests.store', $event), [
            'name' => 'Petugas Baru',
            'email' => 'Petugas@Example.test',
            'desk' => 'Meja 2',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $staffRequest = StaffRequest::query()->firstOrFail();

    expect($staffRequest->status)->toBe(StaffRequestStatus::Pending)
        ->and($staffRequest->user_id)->toBeNull()
        ->and($staffRequest->email)->toBe('petugas@example.test')
        ->and($staffRequest->desk)->toBe('Meja 2');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'staff_request.created',
        'subject_id' => $staffRequest->id,
        'user_id' => $organizer->id,
    ]);
});

it('links an existing runner account when the organizer requests staff access', function () {
    ['organizer' => $organizer] = makeStaffRequestOrganizer();
    $event = Event::factory()->for($organizer->organizer)->create();
    $runner = User::factory()->create(['email' => 'runner@example.test']);

    $this->actingAs($organizer)
        ->post(route('eo.staff-requests.store', $event), [
            'name' => $runner->name,
            'email' => $runner->email,
            'desk' => 'Meja 1',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(StaffRequest::query()->firstOrFail()->user_id)->toBe($runner->id);
});

it('rejects duplicate pending requests for the same event and email', function () {
    ['organizer' => $organizer] = makeStaffRequestOrganizer();
    $event = Event::factory()->for($organizer->organizer)->create();

    StaffRequest::factory()->for($event)->create([
        'requested_by' => $organizer->id,
        'email' => 'petugas@example.test',
        'status' => StaffRequestStatus::Pending,
    ]);

    $this->actingAs($organizer)
        ->post(route('eo.staff-requests.store', $event), [
            'name' => 'Petugas Baru',
            'email' => 'petugas@example.test',
            'desk' => 'Meja 2',
        ])
        ->assertSessionHasErrors('email');

    expect(StaffRequest::query()->count())->toBe(1);
});

it('does not create a staff request for an active organizer account', function () {
    ['organizer' => $organizer] = makeStaffRequestOrganizer();
    $event = Event::factory()->for($organizer->organizer)->create();
    $otherOrganizer = User::factory()->create(['email' => 'organizer@example.test']);
    $otherOrganizer->forceFill(['role' => UserRole::Organizer])->save();
    Organizer::factory()->for($otherOrganizer)->create();

    $this->actingAs($organizer)
        ->post(route('eo.staff-requests.store', $event), [
            'name' => $otherOrganizer->name,
            'email' => $otherOrganizer->email,
            'desk' => 'Meja 1',
        ])
        ->assertSessionHasErrors('email');

    expect(StaffRequest::query()->count())->toBe(0);
});

it('forbids an organizer from requesting staff for another organizer event', function () {
    ['organizer' => $organizer] = makeStaffRequestOrganizer();
    ['organizer' => $otherOrganizer] = makeStaffRequestOrganizer();
    $event = Event::factory()->for($otherOrganizer->organizer)->create();

    $this->actingAs($organizer)
        ->post(route('eo.staff-requests.store', $event), [
            'name' => 'Petugas Baru',
            'email' => 'petugas@example.test',
            'desk' => 'Meja 1',
        ])
        ->assertForbidden();
});

it('lists pending staff requests for admins', function () {
    $admin = makeStaffRequestAdmin();
    StaffRequest::factory()->create([
        'name' => 'Petugas Pending',
        'email' => 'pending@example.test',
        'status' => StaffRequestStatus::Pending,
    ]);
    StaffRequest::factory()->approved()->create([
        'name' => 'Petugas Disetujui',
        'status' => StaffRequestStatus::Approved,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.staff-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/staff-requests/index')
            ->has('requests.data', 1)
            ->where('requests.data.0.name', 'Petugas Pending')
            ->where('filters.status', 'pending'));
});

it('approves a new staff request and creates a staff account with event assignment', function () {
    Notification::fake();

    $admin = makeStaffRequestAdmin();
    $event = Event::factory()->create();
    $staffRequest = StaffRequest::factory()->for($event)->create([
        'name' => 'Petugas Baru',
        'email' => 'petugas@example.test',
        'desk' => 'Meja 2',
        'status' => StaffRequestStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.staff-requests.approve', $staffRequest))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $staff = User::query()->where('email', 'petugas@example.test')->firstOrFail();
    $staffRequest->refresh();

    expect($staff->role)->toBe(UserRole::Staff)
        ->and($staff->email_verified_at)->not->toBeNull()
        ->and($staff->current_team_id)->not->toBeNull()
        ->and($staffRequest->status)->toBe(StaffRequestStatus::Approved)
        ->and($staffRequest->user_id)->toBe($staff->id)
        ->and($staffRequest->reviewed_by)->toBe($admin->id)
        ->and($event->staffAssignments()->where('user_id', $staff->id)->exists())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'staff_request.approved',
        'subject_id' => $staffRequest->id,
        'user_id' => $admin->id,
    ]);

    Notification::assertSentTo($staff, ResetPassword::class);
});

it('approves a request for an existing runner without creating a duplicate user', function () {
    Notification::fake();

    $admin = makeStaffRequestAdmin();
    $event = Event::factory()->create();
    $runner = User::factory()->create(['email' => 'runner@example.test']);
    $staffRequest = StaffRequest::factory()->for($event)->create([
        'user_id' => $runner->id,
        'name' => $runner->name,
        'email' => $runner->email,
        'status' => StaffRequestStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.staff-requests.approve', $staffRequest))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($runner->refresh()->role)->toBe(UserRole::Staff)
        ->and(User::query()->where('email', 'runner@example.test')->count())->toBe(1)
        ->and($event->staffAssignments()->where('user_id', $runner->id)->exists())->toBeTrue();
});

it('rejects a staff request with a review note', function () {
    $admin = makeStaffRequestAdmin();
    $staffRequest = StaffRequest::factory()->create([
        'status' => StaffRequestStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.staff-requests.reject', $staffRequest), [
            'review_note' => 'Data petugas belum lengkap.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $staffRequest->refresh();

    expect($staffRequest->status)->toBe(StaffRequestStatus::Rejected)
        ->and($staffRequest->review_note)->toBe('Data petugas belum lengkap.')
        ->and($staffRequest->reviewed_by)->toBe($admin->id);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'staff_request.rejected',
        'subject_id' => $staffRequest->id,
        'user_id' => $admin->id,
    ]);
});

it('does not approve a staff request for an active organizer', function () {
    $admin = makeStaffRequestAdmin();
    $organizer = User::factory()->create(['email' => 'organizer@example.test']);
    $organizer->forceFill(['role' => UserRole::Organizer])->save();
    Organizer::factory()->for($organizer)->create();
    $staffRequest = StaffRequest::factory()->create([
        'email' => $organizer->email,
        'status' => StaffRequestStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.staff-requests.index'))
        ->patch(route('admin.staff-requests.approve', $staffRequest))
        ->assertRedirect(route('admin.staff-requests.index'))
        ->assertSessionHasErrors('request');

    expect($organizer->refresh()->role)->toBe(UserRole::Organizer)
        ->and($staffRequest->refresh()->status)->toBe(StaffRequestStatus::Pending);
});

it('forbids non-admins from reviewing staff requests', function () {
    $runner = User::factory()->create();
    $staffRequest = StaffRequest::factory()->create();

    $this->actingAs($runner)
        ->patch(route('admin.staff-requests.approve', $staffRequest))
        ->assertForbidden();

    $this->actingAs($runner)
        ->patch(route('admin.staff-requests.reject', $staffRequest), [
            'review_note' => 'Tidak berwenang.',
        ])
        ->assertForbidden();
});

it('records audit logs when an organizer assigns or removes RPC staff', function () {
    ['organizer' => $organizer] = makeStaffRequestOrganizer();
    $event = Event::factory()->for($organizer->organizer)->create();
    $staff = User::factory()->create();
    $staff->forceFill(['role' => UserRole::Staff])->save();

    $this->actingAs($organizer)
        ->post(route('eo.staff.store', $event), [
            'user_id' => $staff->id,
            'desk' => 'Meja 1',
        ])
        ->assertRedirect();

    $assignment = $event->staffAssignments()->where('user_id', $staff->id)->firstOrFail();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'staff.assigned',
        'subject_id' => $assignment->id,
        'user_id' => $organizer->id,
    ]);

    $this->actingAs($organizer)
        ->delete(route('eo.staff.destroy', [$event, $assignment]))
        ->assertRedirect();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'staff.removed',
        'subject_id' => $assignment->id,
        'user_id' => $organizer->id,
    ]);
});

it('does not allow staff to request staff for an event', function () {
    $staff = User::factory()->create();
    $staff->forceFill(['role' => UserRole::Staff])->save();
    $event = Event::factory()->create();

    $this->actingAs($staff)
        ->post(route('eo.staff-requests.store', $event), [
            'name' => 'Petugas Baru',
            'email' => 'petugas@example.test',
            'desk' => 'Meja 1',
        ])
        ->assertForbidden();
});
