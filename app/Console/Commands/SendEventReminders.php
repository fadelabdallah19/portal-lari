<?php

namespace App\Console\Commands;

use App\Actions\Audit\LogAudit;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Mail\EventReminder;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('events:send-reminders {--days=3 : Send reminders for events starting within this many days}')]
#[Description('Queue reminder emails for paid participants of upcoming events')]
class SendEventReminders extends Command
{
    public function handle(LogAudit $logAudit): int
    {
        $days = max(1, (int) $this->option('days'));
        $sentEvents = 0;
        $queuedEmails = 0;

        Event::query()
            ->where('status', EventStatus::Published)
            ->whereNull('reminder_sent_at')
            ->where('start_at', '>', now())
            ->where('start_at', '<=', now()->addDays($days))
            ->with(['registrations' => fn ($query) => $query
                ->where('status', RegistrationStatus::Paid)
                ->with(['event', 'category'])])
            ->chunkById(100, function ($events) use ($logAudit, &$sentEvents, &$queuedEmails): void {
                foreach ($events as $event) {
                    $event->registrations
                        ->each(function (Registration $registration) use (&$queuedEmails): void {
                            Mail::to($registration->participant_email)
                                ->queue(new EventReminder($registration));

                            $queuedEmails++;
                        });

                    $event->forceFill(['reminder_sent_at' => now()])->save();

                    $logAudit->handle(null, 'event.reminders_sent', $event, [
                        'recipient_count' => $event->registrations->count(),
                    ]);

                    $sentEvents++;
                }
            });

        $this->info("Queued {$queuedEmails} reminder email(s) for {$sentEvents} event(s).");

        return self::SUCCESS;
    }
}
