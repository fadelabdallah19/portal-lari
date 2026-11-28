<?php

namespace App\Actions\Tickets;

use App\Models\Event;
use App\Models\Registration;

class TicketQrPayload
{
    /**
     * Build the signed payload that is encoded in a ticket QR code.
     */
    public function handle(Registration $registration): string
    {
        $signature = $this->signature($registration);

        return "PLR1:{$registration->id}:{$registration->event_id}:{$signature}";
    }

    /**
     * Verify a scanned payload and return the matching registration.
     */
    public function verify(string $payload, Event $event): ?Registration
    {
        $parts = explode(':', $payload);

        if (count($parts) !== 4 || $parts[0] !== 'PLR1') {
            return null;
        }

        [, $registrationId, $eventId, $signature] = $parts;

        if ((int) $eventId !== $event->id) {
            return null;
        }

        $registration = Registration::query()
            ->whereKey((int) $registrationId)
            ->where('event_id', $event->id)
            ->first();

        if ($registration === null) {
            return null;
        }

        $expected = $this->signature($registration);

        return hash_equals($expected, $signature) ? $registration : null;
    }

    private function signature(Registration $registration): string
    {
        return hash_hmac(
            'sha256',
            $registration->id.'.'.$registration->event_id,
            $registration->event->qr_secret,
        );
    }
}
