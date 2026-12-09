<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Audit\LogAudit;
use App\Actions\Orders\CancelOrder;
use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminCancelEventRequest;
use App\Http\Requests\AdminUpdateEventRequest;
use App\Mail\EventAnnouncementMail;
use App\Mail\ReviewStatusMail;
use App\Models\Event;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $events = Event::query()
            ->with(['organizer:id,name', 'city:id,name'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('start_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Event $event) => [
                'id' => $event->id,
                'slug' => $event->slug,
                'name' => $event->name,
                'organizer' => $event->organizer->name,
                'city' => $event->city->name,
                'startAt' => $event->start_at->toIso8601String(),
                'status' => $event->status->value,
                'publishedAt' => $event->published_at?->toIso8601String(),
                'cancelledAt' => $event->cancelled_at?->toIso8601String(),
                'cancellationReason' => $event->cancellation_reason,
                'documents' => [
                    'gpx' => isset($event->documents['gpx']) ? route('admin.events.documents.show', [$event, 'gpx']) : null,
                    'permit' => isset($event->documents['permit']) ? route('admin.events.documents.show', [$event, 'permit']) : null,
                    'medicalPlan' => isset($event->documents['medical_plan']) ? route('admin.events.documents.show', [$event, 'medical_plan']) : null,
                ],
            ]);

        return Inertia::render('admin/events/index', [
            'events' => $events,
            'filters' => ['status' => $status],
            'statuses' => array_map(fn (EventStatus $case) => $case->value, EventStatus::cases()),
        ]);
    }

    public function update(AdminUpdateEventRequest $request, Event $event, LogAudit $logAudit): RedirectResponse
    {
        if ($event->status === EventStatus::Cancelled) {
            return back()->withErrors(['status' => 'Event yang sudah dibatalkan tidak dapat diubah statusnya.']);
        }

        $status = EventStatus::from($request->validated('status'));

        $event->update([
            'status' => $status,
            'review_note' => $request->validated('review_note'),
            'published_at' => $status === EventStatus::Published
                ? ($event->published_at ?? now())
                : $event->published_at,
        ]);

        $logAudit->handle($request->user(), 'event.reviewed', $event, [
            'status' => $status->value,
            'review_note' => $request->validated('review_note'),
        ]);

        $event->loadMissing('organizer.user');

        $organizerUser = $event->organizer->user;

        Mail::to($organizerUser->email)->queue(new ReviewStatusMail(
            recipientName: $organizerUser->name,
            reviewableName: $event->name,
            reviewableType: 'event',
            statusLabel: $status->label(),
            reviewNote: $request->validated('review_note'),
            dashboardUrl: route('eo.events.show', $event),
        ));

        return back();
    }

    public function cancel(
        AdminCancelEventRequest $request,
        Event $event,
        CancelOrder $cancelOrder,
        LogAudit $logAudit,
    ): RedirectResponse {
        if ($event->status === EventStatus::Cancelled) {
            return back()->withErrors(['event' => 'Event sudah dibatalkan.']);
        }

        $reason = $request->validated('reason');

        $recipientEmails = $event->registrations()
            ->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::Paid])
            ->pluck('participant_email')
            ->filter()
            ->unique()
            ->values();

        DB::transaction(function () use ($event, $reason, $cancelOrder, $logAudit, $request): void {
            $lockedEvent = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEvent->status === EventStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'event' => 'Event sudah dibatalkan.',
                ]);
            }

            $lockedEvent->update([
                'status' => EventStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $pendingOrders = Order::query()
                ->where('status', OrderStatus::Pending)
                ->whereHas('registrations', fn ($query) => $query->where('event_id', $lockedEvent->id))
                ->get();

            $pendingOrders->each(fn (Order $order) => $cancelOrder->handle($order));

            $logAudit->handle($request->user(), 'event.cancelled', $lockedEvent, [
                'reason' => $reason,
                'cancelled_order_ids' => $pendingOrders->modelKeys(),
            ]);
        });

        $event->refresh()->loadMissing('organizer.user');

        $organizerUser = $event->organizer->user;

        Mail::to($organizerUser->email)->queue(new ReviewStatusMail(
            recipientName: $organizerUser->name,
            reviewableName: $event->name,
            reviewableType: 'event',
            statusLabel: EventStatus::Cancelled->label(),
            reviewNote: $reason,
            dashboardUrl: route('eo.events.show', $event),
        ));

        $recipientEmails->each(function (string $email) use ($event, $reason): void {
            Mail::to($email)->queue(new EventAnnouncementMail(
                $event->name,
                'Event dibatalkan: '.$event->name,
                $reason,
            ));
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Event dibatalkan dan peserta telah diberi notifikasi.',
        ]);

        return back();
    }
}
