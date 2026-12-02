<?php

namespace App\Http\Controllers\Rpc;

use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Handover;
use App\Models\Registration;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $eventQuery = Event::query()
            ->when($user->role !== UserRole::Admin, fn ($query) => $query
                ->whereHas('staffAssignments', fn ($staffQuery) => $staffQuery
                    ->where('user_id', $user->id)))
            ->with(['staffAssignments' => fn ($query) => $query
                ->where('user_id', $user->id)
                ->select(['id', 'event_id', 'user_id', 'desk'])])
            ->withCount([
                'registrations as paid_registrations_count' => fn ($query) => $query
                    ->where('status', RegistrationStatus::Paid),
                'registrations as handovers_count' => fn ($query) => $query
                    ->whereHas('handover'),
            ])
            ->orderBy('start_at');

        $events = (clone $eventQuery)->get();

        $eventIds = $events->pluck('id');

        $paidRegistrations = Registration::query()
            ->whereIn('event_id', $eventIds)
            ->where('status', RegistrationStatus::Paid)
            ->count();

        $handovers = Handover::query()
            ->whereHas('registration', fn ($query) => $query
                ->whereIn('event_id', $eventIds))
            ->count();

        $recentHandovers = Handover::query()
            ->where('staff_id', $user->id)
            ->with([
                'registration:id,participant_name,bib,event_id',
                'registration.event:id,name',
            ])
            ->latest('handed_at')
            ->limit(5)
            ->get()
            ->map(fn (Handover $handover): array => [
                'id' => $handover->id,
                'participantName' => $handover->registration->participant_name,
                'bib' => $handover->registration->bib,
                'event' => $handover->registration->event->name,
                'desk' => $handover->desk,
                'handedAt' => $handover->handed_at->toIso8601String(),
            ]);

        return Inertia::render('rpc/dashboard', [
            'stats' => [
                'events' => $events->count(),
                'paidRegistrations' => $paidRegistrations,
                'handovers' => $handovers,
                'remaining' => max(0, $paidRegistrations - $handovers),
            ],
            'events' => $events->map(fn (Event $event): array => [
                'id' => $event->id,
                'name' => $event->name,
                'startAt' => $event->start_at->toIso8601String(),
                'venue' => $event->venue,
                'desk' => $event->staffAssignments->first()?->desk,
                'paidRegistrations' => $event->paid_registrations_count,
                'handovers' => $event->handovers_count,
                'remaining' => max(0, $event->paid_registrations_count - $event->handovers_count),
            ]),
            'recentHandovers' => $recentHandovers,
        ]);
    }
}
