<x-mail::message>
# Pengingat event

Halo {{ $registration->participant_name }},

Event **{{ $registration->event->name }}** akan segera berlangsung.

- Tanggal: {{ $registration->event->start_at->translatedFormat('d F Y, H:i') }}
- Lokasi: {{ $registration->event->venue }}
- BIB: {{ $registration->bib }}
- Kategori: {{ $registration->category->name }}

Jangan lupa membawa e-ticket dan identitas saat mengambil race pack.

<x-mail::button :url="$ticketUrl">
Buka E-ticket
</x-mail::button>

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
