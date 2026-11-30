<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Enums\OrganizerStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\Organizer;
use App\Models\Registration;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => [
                'organizers' => Organizer::query()->count(),
                'pendingOrganizers' => Organizer::query()->where('status', OrganizerStatus::Pending)->count(),
                'events' => Event::query()->count(),
                'activeEvents' => Event::query()->where('status', EventStatus::Published)->count(),
                'pendingEvents' => Event::query()->where('status', EventStatus::Submitted)->count(),
                'paidOrders' => Order::query()->where('status', OrderStatus::Paid)->count(),
                'revenue' => (int) Order::query()->where('status', OrderStatus::Paid)->sum('total'),
                'paidRegistrations' => Registration::query()->where('status', RegistrationStatus::Paid)->count(),
            ],
            'pendingOrganizers' => Organizer::query()
                ->where('status', OrganizerStatus::Pending)
                ->with('user:id,name,email')
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (Organizer $organizer) => [
                    'id' => $organizer->id,
                    'name' => $organizer->name,
                    'user' => $organizer->user->name,
                    'email' => $organizer->user->email,
                    'createdAt' => $organizer->created_at?->toIso8601String(),
                ]),
            'pendingEvents' => Event::query()
                ->where('status', EventStatus::Submitted)
                ->with(['organizer:id,name', 'city:id,name'])
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (Event $event) => [
                    'id' => $event->id,
                    'name' => $event->name,
                    'organizer' => $event->organizer->name,
                    'city' => $event->city->name,
                    'startAt' => $event->start_at->toIso8601String(),
                ]),
        ]);
    }
}
