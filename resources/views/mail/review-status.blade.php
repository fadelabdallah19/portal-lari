<x-mail::message>
# Status {{ $reviewableType }}

Halo {{ $recipientName }},

{{ $reviewableName }} sekarang berstatus **{{ $statusLabel }}**.

@if ($reviewNote)
Catatan dari admin:

> {{ $reviewNote }}
@endif

Buka dashboard untuk melihat detail dan tindakan yang diperlukan.

<x-mail::button :url="$dashboardUrl">
Buka dashboard
</x-mail::button>

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
