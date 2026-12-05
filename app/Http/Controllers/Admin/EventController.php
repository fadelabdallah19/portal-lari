<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Audit\LogAudit;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUpdateEventRequest;
use App\Mail\ReviewStatusMail;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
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
}
