<?php

namespace App\Actions\Tickets;

use App\Models\Registration;
use App\Services\QrCodeService;
use App\Services\SimplePdfService;

class GenerateTicketPdf
{
    public function __construct(
        private TicketQrPayload $ticketQrPayload,
        private QrCodeService $qrCodeService,
        private SimplePdfService $simplePdfService,
    ) {}

    public function handle(Registration $registration): string
    {
        $registration->loadMissing(['event', 'category', 'rpcSlot']);

        $payload = $this->ticketQrPayload->handle($registration);
        $qrJpeg = $this->qrCodeService->jpeg($payload, 320, 4);

        return $this->simplePdfService->render([
            ['text' => 'E-TICKET', 'size' => 24, 'bold' => true],
            ['text' => $registration->event->name, 'size' => 18, 'bold' => true],
            ['text' => 'Nomor BIB: '.$registration->bib, 'size' => 16, 'bold' => true],
            ['text' => 'Peserta: '.$registration->participant_name],
            ['text' => 'Kategori: '.$registration->category->name],
            ['text' => 'Tanggal: '.$registration->event->start_at->translatedFormat('d F Y, H:i')],
            ['text' => 'Lokasi: '.$registration->event->venue],
            ['text' => 'RPC: '.(optional($registration->rpcSlot)->location ?? 'Belum memilih slot')],
            ['text' => 'Status: '.$registration->status->value],
            ['text' => 'Tunjukkan QR ini kepada petugas saat mengambil race pack.'],
        ], $qrJpeg);
    }
}
