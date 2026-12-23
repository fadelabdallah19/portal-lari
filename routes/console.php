<?php

use App\Models\TeamInvitation;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    TeamInvitation::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->delete();
})->daily()->description('Delete expired team invitations');

Schedule::command('orders:expire')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('events:send-reminders')->daily()->withoutOverlapping()->onOneServer();
Schedule::command('privacy:purge-proofs')->daily()->withoutOverlapping()->onOneServer();
