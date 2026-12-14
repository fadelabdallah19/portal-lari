<?php

namespace App\Actions\Tickets;

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Services\QrCodeService;
use App\Services\SimplePdfService;
use Carbon\CarbonImmutable;

class GenerateTicketPdf
{
    public function __construct(
        private TicketQrPayload $ticketQrPayload,
        private QrCodeService $qrCodeService,
        private SimplePdfService $simplePdfService,
    ) {}

    public function handle(Registration $registration): string
    {
        $registration->loadMissing(['event.city', 'category', 'rpcSlot']);

        $startAt = $registration->event->startAtInVenueTimezone();
        $localizedStartAt = $startAt->locale('id');
        $startAt = $localizedStartAt instanceof CarbonImmutable ? $localizedStartAt : $startAt;

        $payload = $this->ticketQrPayload->handle($registration);
        $qrJpeg = $this->qrCodeService->jpeg($payload, 320, 4);

        $statusLabel = match ($registration->status) {
            RegistrationStatus::Paid => 'LUNAS',
            RegistrationStatus::Pending => 'MENUNGGU PEMBAYARAN',
            RegistrationStatus::Expired => 'KEDALUWARSA',
            RegistrationStatus::Cancelled => 'DIBATALKAN',
        };

        return $this->simplePdfService->renderTicket([
            'event' => $registration->event->name,
            'bib' => $registration->bib ?? '-',
            'participant' => $registration->participant_name,
            'category' => $registration->category->name,
            'schedule' => $startAt->translatedFormat('d F Y, H:i').' '.$startAt->format('T'),
            'venue' => $registration->event->venue,
            'rpc' => optional($registration->rpcSlot)->location ?? 'Belum memilih slot',
            'status' => $registration->status->value,
            'status_label' => $statusLabel,
        ], $qrJpeg);
    }
}
