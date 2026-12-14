<?php

use App\Enums\TeamRole;
use App\Enums\UserRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('registration screen includes team invitation context', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Laravel Team']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $owner->id,
    ]);

    $response = $this->get(route('register', ['invitation' => $invitation->code]));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/register')
        ->where('teamInvitation.code', $invitation->code)
        ->where('teamInvitation.teamName', 'Laravel Team'),
    );
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();

    $user = User::where('email', 'test@example.com')->first();
    $response->assertRedirect(route('dashboard'));

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::Runner);
});

test('new users are auto-verified without a verification email when enabled', function () {
    Mail::fake();
    config(['fortify.auto_verify_registration' => true]);

    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'auto-verified@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();

    $user = User::where('email', 'auto-verified@example.com')->firstOrFail();

    $response->assertRedirect(route('dashboard'));

    expect($user->hasVerifiedEmail())->toBeTrue();
    Mail::assertNothingSent();
    Mail::assertNothingQueued();
});

test('new users remain unverified when auto-verification is disabled', function () {
    config(['fortify.auto_verify_registration' => false]);

    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'unverified@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'unverified@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse();
});
