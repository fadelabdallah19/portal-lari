<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\GenerateTicketPdf;
use App\Actions\Tickets\TicketQrPayload;
use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\ProxyRequest;
use App\Models\Order;
use App\Models\Registration;
use App\Services\QrCodeService;
use App\Services\SimplePdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $registrations = Registration::query()
            ->where('user_id', $request->user()->id)
            ->with(['event:id,slug,name,start_at,venue', 'category:id,name', 'rpcSlot:id,location,start_at'])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Registration $registration) => [
                'id' => $registration->id,
                'event' => $registration->event->name,
                'eventSlug' => $registration->event->slug,
                'category' => $registration->category->name,
                'bib' => $registration->bib,
                'jerseySize' => $registration->jersey_size,
                'finishTimeSeconds' => $registration->finish_time_seconds,
                'finishRank' => $registration->finish_rank,
                'status' => $registration->status->value,
                'racepackStatus' => $registration->racepack_status->value,
                'startAt' => $registration->event->start_at->toIso8601String(),
                'venue' => $registration->event->venue,
                'rpcLocation' => $registration->rpcSlot?->location,
                'rpcStartAt' => $registration->rpcSlot?->start_at?->toIso8601String(),
            ]);

        $pendingOrders = Order::query()
            ->where('user_id', $request->user()->id)
            ->where('status', OrderStatus::Pending)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('registrations.event:id,name,slug')
            ->latest()
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'code' => $order->code,
                'total' => $order->total,
                'expiresAt' => $order->expires_at?->toIso8601String(),
                'event' => $order->registrations->first()?->event?->name,
                'eventSlug' => $order->registrations->first()?->event?->slug,
            ]);

        return Inertia::render('tickets/index', [
            'registrations' => $registrations,
            'pendingOrders' => $pendingOrders,
        ]);
    }

    public function show(Registration $registration, TicketQrPayload $ticketQrPayload, QrCodeService $qrCodeService): Response
    {
        Gate::authorize('view', $registration);

        $registration->load(['event', 'category', 'rpcSlot', 'handover', 'order']);

        $payload = $registration->status === RegistrationStatus::Paid
            ? $ticketQrPayload->handle($registration)
            : null;

        return Inertia::render('tickets/show', [
            'registration' => [
                'id' => $registration->id,
                'participantName' => $registration->participant_name,
                'participantEmail' => $registration->participant_email,
                'bib' => $registration->bib,
                'jerseySize' => $registration->jersey_size,
                'finishTimeSeconds' => $registration->finish_time_seconds,
                'finishRank' => $registration->finish_rank,
                'status' => $registration->status->value,
                'proxyName' => $registration->proxy_name,
                'racepackStatus' => $registration->racepack_status->value,
                'event' => [
                    'id' => $registration->event->id,
                    'slug' => $registration->event->slug,
                    'name' => $registration->event->name,
                    'startAt' => $registration->event->start_at->toIso8601String(),
                    'venue' => $registration->event->venue,
                    'city' => $registration->event->city->name,
                ],
                'category' => $registration->category->name,
                'rpcSlot' => $registration->rpcSlot === null ? null : [
                    'location' => $registration->rpcSlot->location,
                    'startAt' => $registration->rpcSlot->start_at->toIso8601String(),
                    'endAt' => $registration->rpcSlot->end_at->toIso8601String(),
                ],
                'handover' => $registration->handover === null ? null : [
                    'receiverName' => $registration->handover->receiver_name,
                    'receiverType' => $registration->handover->receiver_type->value,
                    'handedAt' => $registration->handover->handed_at->toIso8601String(),
                    'desk' => $registration->handover->desk,
                ],
                'qr' => $payload === null ? null : [
                    'payload' => $payload,
                    'svg' => $qrCodeService->svg($payload),
                ],
            ],
        ]);
    }

    public function pdf(Registration $registration, GenerateTicketPdf $generateTicketPdf): HttpResponse
    {
        Gate::authorize('view', $registration);

        abort_unless($registration->status === RegistrationStatus::Paid, 403);

        return response($generateTicketPdf->handle($registration), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="e-ticket-'.($registration->bib ?? $registration->id).'.pdf"',
        ]);
    }

    public function calendar(Registration $registration): HttpResponse
    {
        Gate::authorize('view', $registration);

        $registration->loadMissing('event');
        $event = $registration->event;
        $start = $event->start_at->copy()->utc()->format('Ymd\THis\Z');
        $end = $event->start_at->copy()->addHours(3)->utc()->format('Ymd\THis\Z');
        $escape = static fn (string $value): string => str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'],
            $value,
        );
        $calendar = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Portal Lari//Race Event//ID',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:registration-'.$registration->id.'@portal-lari',
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start,
            'DTEND:'.$end,
            'SUMMARY:'.$escape($event->name),
            'LOCATION:'.$escape($event->venue.', '.$event->city->name),
            'DESCRIPTION:'.$escape('BIB '.$registration->bib.' · '.$registration->category->name),
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);

        return response($calendar, 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="event-'.str($event->slug)->slug().'.ics"',
        ]);
    }

    public function proxy(ProxyRequest $request, Registration $registration): RedirectResponse
    {
        Gate::authorize('updateProxy', $registration);

        abort_unless($registration->status === RegistrationStatus::Paid, 403);

        $registration->update(['proxy_name' => $request->validated('proxy_name')]);

        return back();
    }

    public function proxyLetter(Registration $registration, SimplePdfService $simplePdfService): HttpResponse
    {
        Gate::authorize('view', $registration);

        abort_if(blank($registration->proxy_name), 404);

        $registration->loadMissing(['event', 'category']);

        $pdf = $simplePdfService->render([
            ['text' => 'SURAT KUASA PENGAMBILAN RACE PACK', 'size' => 18, 'bold' => true],
            ['text' => 'Saya yang bertanda tangan di bawah ini:'],
            ['text' => 'Nama peserta: '.$registration->participant_name],
            ['text' => 'BIB: '.$registration->bib],
            ['text' => 'Event: '.$registration->event->name],
            ['text' => 'Kategori: '.$registration->category->name],
            ['text' => 'Dengan ini memberi kuasa kepada:'],
            ['text' => 'Nama penerima: '.$registration->proxy_name, 'bold' => true],
            ['text' => 'Untuk mengambil race pack atas nama saya pada event tersebut.'],
            ['text' => 'Surat kuasa ini dibuat untuk keperluan pengambilan race pack.'],
        ]);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="surat-kuasa-'.($registration->bib ?? $registration->id).'.pdf"',
        ]);
    }
}
