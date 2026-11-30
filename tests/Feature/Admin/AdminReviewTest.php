<?php

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Enums\OrganizerStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Order;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function makeAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    return $admin;
}

it('shows platform stats and pending reviews on the admin dashboard', function () {
    $admin = makeAdmin();
    Organizer::factory()->pending()->create();
    Event::factory()->submitted()->create();
    $paidOrder = Order::factory()->create([
        'status' => OrderStatus::Paid,
        'total' => 250_000,
    ]);
    Registration::factory()
        ->for($paidOrder)
        ->paid()
        ->create(['status' => RegistrationStatus::Paid]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('stats.pendingOrganizers', 1)
            ->where('stats.pendingEvents', 1)
            ->where('stats.paidOrders', 1)
            ->where('stats.revenue', 250_000)
            ->where('stats.paidRegistrations', 1)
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

it('forbids non-admin users from the admin panel', function () {
    $runner = User::factory()->create();
    $organizer = User::factory()->create();
    $organizer->forceFill(['role' => UserRole::Organizer])->save();

    $this->actingAs($runner)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($organizer)->get(route('admin.organizers.index'))->assertForbidden();
});
