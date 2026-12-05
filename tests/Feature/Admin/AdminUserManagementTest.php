<?php

use App\Enums\OrganizerStatus;
use App\Enums\UserRole;
use App\Models\Organizer;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function makeAdminUser(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    return $admin;
}

it('lists internal portal users by default', function () {
    $admin = makeAdminUser();
    $staff = User::factory()->create(['name' => 'Siti Staff']);
    $staff->forceFill(['role' => UserRole::Staff])->save();
    User::factory()->create(['name' => 'Budi Runner']);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 2)
            ->where('filters.role', 'internal'));
});

it('filters and searches runner accounts', function () {
    $admin = makeAdminUser();
    User::factory()->create([
        'name' => 'Budi Runner',
        'email' => 'budi@example.test',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['role' => 'runner']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Budi Runner')
            ->where('filters.role', 'runner'));

    $this->actingAs($admin)
        ->get(route('admin.users.index', [
            'role' => 'runner',
            'search' => 'Budi',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Budi Runner')
            ->where('filters.search', 'Budi')
            ->where('filters.role', 'runner'));
});

it('updates a user role and records an audit log', function () {
    $admin = makeAdminUser();
    $runner = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $runner), ['role' => 'staff'])
        ->assertRedirect();

    expect($runner->refresh()->role)->toBe(UserRole::Staff);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'user.role_updated',
        'subject_id' => $runner->id,
        'user_id' => $admin->id,
    ]);
});

it('does not let an admin change their own role', function () {
    $admin = makeAdminUser();

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->patch(route('admin.users.update', $admin), ['role' => 'runner'])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('role');

    expect($admin->refresh()->role)->toBe(UserRole::Admin);
});

it('does not let an admin change an organizer role directly', function () {
    $admin = makeAdminUser();
    $organizer = User::factory()->create();
    $organizer->forceFill(['role' => UserRole::Organizer])->save();
    Organizer::factory()->for($organizer)->create();

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->patch(route('admin.users.update', $organizer), ['role' => 'runner'])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('role');

    expect($organizer->refresh()->role)->toBe(UserRole::Organizer);
});

it('rejects assigning the organizer role directly', function () {
    $admin = makeAdminUser();
    $runner = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $runner), ['role' => 'organizer'])
        ->assertSessionHasErrors('role');

    expect($runner->refresh()->role)->toBe(UserRole::Runner);
});

it('forbids non-admin users from managing users', function () {
    $runner = User::factory()->create();
    $staff = User::factory()->create();
    $staff->forceFill(['role' => UserRole::Staff])->save();

    $this->actingAs($runner)
        ->get(route('admin.users.index'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->patch(route('admin.users.update', $runner), ['role' => 'admin'])
        ->assertForbidden();
});

it('lets an admin change the role of a rejected organizer', function () {
    $admin = makeAdminUser();
    $user = User::factory()->create();
    Organizer::factory()->for($user)->create([
        'status' => OrganizerStatus::Rejected,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $user), ['role' => 'staff'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($user->refresh()->role)->toBe(UserRole::Staff);
});
