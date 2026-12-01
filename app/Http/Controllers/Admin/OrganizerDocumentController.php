<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organizer;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrganizerDocumentController extends Controller
{
    public function show(Organizer $organizer, int $document): BinaryFileResponse
    {
        $file = $organizer->documents[$document] ?? null;
        abort_unless(is_array($file) && isset($file['path']), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($file['path']), 404);

        return response()->download($disk->path($file['path']), ($file['label'] ?? 'Dokumen').'.'.pathinfo($file['path'], PATHINFO_EXTENSION));
    }
}
