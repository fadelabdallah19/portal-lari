<?php

use App\Models\TeamInvitation;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    TeamInvitation::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->delete();
})->daily()->description('Delete expired team invitations');

Schedule::command('orders:expire')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('events:send-reminders')->daily()->withoutOverlapping();
Schedule::command('privacy:purge-proofs')->daily()->withoutOverlapping();
