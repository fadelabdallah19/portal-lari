<?php

use App\Mail\EventReminder;
use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\Mail;

it('queues reminders for paid participants of upcoming events', function () {
    Mail::fake();
    $event = Event::factory()->create([
        'name' => 'Reminder Run',
        'start_at' => now()->addDays(2),
    ]);
    $category = Category::factory()->for($event)->create();
    $paid = Registration::factory()->for($event)->for($category)->paid()->create([
        'participant_email' => 'paid@example.test',
    ]);
    Registration::factory()->for($event)->for($category)->create([
        'participant_email' => 'pending@example.test',
    ]);

    $this->artisan('events:send-reminders')
        ->expectsOutputToContain('Queued 1 reminder email(s)')
        ->assertSuccessful();

    expect($event->refresh()->reminder_sent_at)->not->toBeNull()
        ->and($paid->refresh()->status->value)->toBe('paid');

    Mail::assertQueued(
        EventReminder::class,
        fn (EventReminder $mail): bool => $mail->hasTo('paid@example.test'),
    );
    Mail::assertNotQueued(
        EventReminder::class,
        fn (EventReminder $mail): bool => $mail->hasTo('pending@example.test'),
    );

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'event.reminders_sent',
        'subject_id' => $event->id,
    ]);
});

it('does not send reminders twice for the same event', function () {
    Mail::fake();
    $event = Event::factory()->create([
        'start_at' => now()->addDays(2),
        'reminder_sent_at' => now()->subDay(),
    ]);
    $category = Category::factory()->for($event)->create();
    Registration::factory()->for($event)->for($category)->paid()->create();

    $this->artisan('events:send-reminders')
        ->expectsOutputToContain('Queued 0 reminder email(s)')
        ->assertSuccessful();

    Mail::assertNotQueued(EventReminder::class);
});

it('ignores events outside the reminder window', function () {
    Mail::fake();
    $event = Event::factory()->create([
        'start_at' => now()->addDays(10),
    ]);
    $category = Category::factory()->for($event)->create();
    Registration::factory()->for($event)->for($category)->paid()->create();

    $this->artisan('events:send-reminders')->assertSuccessful();

    expect($event->refresh()->reminder_sent_at)->toBeNull();
    Mail::assertNotQueued(EventReminder::class);
});
