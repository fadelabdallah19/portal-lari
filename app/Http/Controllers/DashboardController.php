<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Order;
use App\Models\Registration;
use App\Models\TeamInvitation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $email = strtolower($user->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        $activePendingOrders = Order::query()
            ->where('user_id', $user->id)
            ->where('status', OrderStatus::Pending)
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()));

        $pendingOrders = (clone $activePendingOrders)
            ->with('registrations.event:id,name,slug')
            ->latest()
            ->limit(3)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'code' => $order->code,
                'total' => $order->total,
                'expiresAt' => $order->expires_at?->toIso8601String(),
                'event' => $order->registrations->first()?->event?->name,
                'eventSlug' => $order->registrations->first()?->event?->slug,
            ]);

        $upcomingTickets = Registration::query()
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Paid)
            ->whereHas('event', fn ($query) => $query->where('start_at', '>=', now()))
            ->with([
                'event:id,slug,name,start_at,venue',
                'category:id,name',
                'rpcSlot:id,location,start_at',
            ])
            ->orderBy('id')
            ->limit(3)
            ->get()
            ->map(fn (Registration $registration): array => [
                'id' => $registration->id,
                'event' => $registration->event->name,
                'eventSlug' => $registration->event->slug,
                'category' => $registration->category->name,
                'bib' => $registration->bib,
                'status' => $registration->status->value,
                'startAt' => $registration->event->start_at->toIso8601String(),
                'venue' => $registration->event->venue,
                'rpcLocation' => $registration->rpcSlot?->location,
                'rpcStartAt' => $registration->rpcSlot?->start_at?->toIso8601String(),
            ]);

        $recommendedEvents = Event::query()
            ->publiclyVisible()
            ->where('start_at', '>', now())
            ->with(['city:id,name', 'organizer:id,name'])
            ->orderBy('start_at')
            ->limit(3)
            ->get()
            ->map(fn (Event $event): array => [
                'id' => $event->id,
                'slug' => $event->slug,
                'name' => $event->name,
                'startAt' => $event->start_at->toIso8601String(),
                'city' => $event->city->name,
                'organizer' => $event->organizer->name,
            ]);

        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'stats' => [
                'paidTickets' => Registration::query()
                    ->where('user_id', $user->id)
                    ->where('status', RegistrationStatus::Paid)
                    ->count(),
                'upcomingTickets' => Registration::query()
                    ->where('user_id', $user->id)
                    ->where('status', RegistrationStatus::Paid)
                    ->whereHas('event', fn ($query) => $query->where('start_at', '>=', now()))
                    ->count(),
                'pendingOrders' => (clone $activePendingOrders)->count(),
                'organizerStatus' => $user->organizer?->status->value,
            ],
            'pendingOrders' => $pendingOrders,
            'upcomingTickets' => $upcomingTickets,
            'recommendedEvents' => $recommendedEvents,
        ]);
    }
}
