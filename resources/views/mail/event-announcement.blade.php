<x-mail::message>
# {{ $eventName }}

## {{ $announcementSubject }}

{{ $announcementBody }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
