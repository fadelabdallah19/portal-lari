<?php

namespace App\Http\Controllers\Eo;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Handover;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', Event::class);

        $user = $request->user();

        $eventQuery = Event::query()
            ->when($user->role !== UserRole::Admin, fn ($query) => $query
                ->whereHas('organizer', fn ($organizerQuery) => $organizerQuery
                    ->where('user_id', $user->id)));

        $eventIds = (clone $eventQuery)->select('id')->pluck('id');

        $registrationQuery = Registration::query()
            ->whereIn('event_id', $eventIds);

        $stats = [
            'events' => (clone $eventQuery)->count(),
            'publishedEvents' => (clone $eventQuery)
                ->where('status', EventStatus::Published)
                ->count(),
            'submittedEvents' => (clone $eventQuery)
                ->where('status', EventStatus::Submitted)
                ->count(),
            'revisionEvents' => (clone $eventQuery)
                ->where('status', EventStatus::Revision)
                ->count(),
            'paidRegistrations' => (clone $registrationQuery)
                ->where('status', RegistrationStatus::Paid)
                ->count(),
            'pendingRegistrations' => (clone $registrationQuery)
                ->where('status', RegistrationStatus::Pending)
                ->count(),
            'revenue' => (int) (clone $registrationQuery)
                ->where('status', RegistrationStatus::Paid)
                ->sum('price'),
            'handovers' => Handover::query()
                ->whereHas('registration', fn ($query) => $query
                    ->whereIn('event_id', $eventIds))
                ->count(),
        ];

        $upcomingEvents = (clone $eventQuery)
            ->with('city:id,name')
            ->withCount([
                'registrations as paid_registrations_count' => fn ($query) => $query
                    ->where('status', RegistrationStatus::Paid),
                'registrations as pending_registrations_count' => fn ($query) => $query
                    ->where('status', RegistrationStatus::Pending),
                'registrations as handovers_count' => fn ($query) => $query
                    ->whereHas('handover'),
            ])
            ->where('start_at', '>=', now())
            ->orderBy('start_at')
            ->limit(5)
            ->get()
            ->map(fn (Event $event): array => [
                'id' => $event->id,
                'name' => $event->name,
                'city' => $event->city->name,
                'startAt' => $event->start_at->toIso8601String(),
                'status' => $event->status->value,
                'paidRegistrations' => $event->paid_registrations_count,
                'pendingRegistrations' => $event->pending_registrations_count,
                'handovers' => $event->handovers_count,
            ]);

        $attentionEvents = (clone $eventQuery)
            ->with('city:id,name')
            ->whereIn('status', [EventStatus::Submitted, EventStatus::Revision])
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (Event $event): array => [
                'id' => $event->id,
                'name' => $event->name,
                'city' => $event->city->name,
                'status' => $event->status->value,
                'reviewNote' => $event->review_note,
                'updatedAt' => $event->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('eo/dashboard', [
            'stats' => $stats,
            'upcomingEvents' => $upcomingEvents,
            'attentionEvents' => $attentionEvents,
            'organizerStatus' => $user->organizer?->status->value,
            'organizerReviewNote' => $user->organizer?->review_note,
        ]);
    }
}
