<x-mail::message>
# Pembayaran berhasil

Halo {{ $registration->participant_name }},

Pendaftaran kamu untuk **{{ $registration->event->name }}** sudah kami terima.

- Kategori: {{ $registration->category->name }}
- Nomor BIB: {{ $registration->bib }}
- Tanggal event: {{ $registration->event->start_at->translatedFormat('d F Y, H:i') }}
- Lokasi: {{ $registration->event->venue }}

E-ticket dan QR pengambilan race pack bisa dibuka melalui tombol di bawah.

<x-mail::button :url="$ticketUrl">
Buka E-ticket
</x-mail::button>

Tunjukkan QR tersebut kepada petugas saat mengambil race pack. Jika diwakilkan, bawa surat kuasa yang tersedia di halaman tiket.

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
