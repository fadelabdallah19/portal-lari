<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EventDocumentController extends Controller
{
    public function show(Event $event, string $document): BinaryFileResponse
    {
        Gate::authorize('view', $event);

        $path = $event->documents[$document] ?? null;
        abort_unless(is_string($path) && in_array($document, ['gpx', 'permit', 'medical_plan'], true), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->download($disk->path($path));
    }
}
