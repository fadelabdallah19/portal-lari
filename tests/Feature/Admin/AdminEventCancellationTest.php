<?php

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Mail\EventAnnouncementMail;
use App\Mail\ReviewStatusMail;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

function makeEventCancellationAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    return $admin;
}

it('cancels an event, cancels pending orders, and notifies organizers and participants', function () {
    Mail::fake();

    $admin = makeEventCancellationAdmin();
    $organizerUser = User::factory()->create();
    $organizerUser->forceFill(['role' => UserRole::Organizer])->save();
    $organizer = Organizer::factory()->for($organizerUser)->create();
    $event = Event::factory()->for($organizer)->create([
        'name' => 'Event Dibatalkan',
    ]);
    $category = Category::factory()->for($event)->create();

    $pendingOrder = Order::factory()->create(['status' => OrderStatus::Pending]);
    $pendingRegistration = Registration::factory()
        ->for($pendingOrder)
        ->for($event)
        ->for($category)
        ->create([
            'status' => RegistrationStatus::Pending,
            'participant_email' => 'pending@example.test',
        ]);

    $paidOrder = Order::factory()->create(['status' => OrderStatus::Paid]);
    $paidRegistration = Registration::factory()
        ->for($paidOrder)
        ->for($event)
        ->for($category)
        ->paid()
        ->create([
            'participant_email' => 'paid@example.test',
        ]);

    $this->actingAs($admin)
        ->patch(route('admin.events.cancel', $event), [
            'reason' => 'Izin keramaian dicabut oleh pihak berwenang.',
        ])
        ->assertRedirect();

    expect($event->refresh()->status)->toBe(EventStatus::Cancelled)
        ->and($event->cancelled_at)->not->toBeNull()
        ->and($event->cancellation_reason)->toBe('Izin keramaian dicabut oleh pihak berwenang.')
        ->and($pendingOrder->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($pendingRegistration->refresh()->status)->toBe(RegistrationStatus::Cancelled)
        ->and($paidOrder->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($paidRegistration->refresh()->status)->toBe(RegistrationStatus::Paid);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'event.cancelled',
        'subject_id' => $event->id,
        'user_id' => $admin->id,
    ]);

    $this->get(route('events.show', $event->slug))->assertNotFound();

    Mail::assertQueued(
        ReviewStatusMail::class,
        fn (ReviewStatusMail $mail): bool => $mail->hasTo($organizerUser->email)
            && $mail->statusLabel === 'Dibatalkan'
            && $mail->reviewNote === 'Izin keramaian dicabut oleh pihak berwenang.',
    );

    Mail::assertQueued(
        EventAnnouncementMail::class,
        fn (EventAnnouncementMail $mail): bool => $mail->hasTo('pending@example.test')
            && $mail->announcementSubject === 'Event dibatalkan: Event Dibatalkan',
    );

    Mail::assertQueued(
        EventAnnouncementMail::class,
        fn (EventAnnouncementMail $mail): bool => $mail->hasTo('paid@example.test')
            && $mail->announcementSubject === 'Event dibatalkan: Event Dibatalkan',
    );
});

it('requires a reason before cancelling an event', function () {
    $admin = makeEventCancellationAdmin();
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.events.cancel', $event), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    expect($event->refresh()->status)->toBe(EventStatus::Published);
});

it('forbids non-admin users from cancelling events', function () {
    $runner = User::factory()->create();
    $event = Event::factory()->create();

    $this->actingAs($runner)
        ->patch(route('admin.events.cancel', $event), [
            'reason' => 'Percobaan pembatalan.',
        ])
        ->assertForbidden();

    expect($event->refresh()->status)->toBe(EventStatus::Published);
});

it('does not let organizers edit or resubmit a cancelled event', function () {
    $organizerUser = User::factory()->create();
    $organizerUser->forceFill(['role' => UserRole::Organizer])->save();
    $organizer = Organizer::factory()->for($organizerUser)->create();
    $event = Event::factory()->for($organizer)->cancelled()->create();

    $this->actingAs($organizerUser)
        ->patch(route('eo.events.update', $event), ['name' => 'Nama Baru'])
        ->assertForbidden();

    $this->actingAs($organizerUser)
        ->post(route('eo.events.submit', $event))
        ->assertForbidden();

    expect($event->refresh()->status)->toBe(EventStatus::Cancelled);
});

it('does not let admins change the status of a cancelled event', function () {
    $admin = makeEventCancellationAdmin();
    $event = Event::factory()->cancelled()->create();

    $this->actingAs($admin)
        ->patch(route('admin.events.update', $event), [
            'status' => 'published',
            'review_note' => 'Coba tayangkan kembali.',
        ])
        ->assertSessionHasErrors('status');

    expect($event->refresh()->status)->toBe(EventStatus::Cancelled);
});
