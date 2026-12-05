<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Audit\LogAudit;
use App\Enums\OrganizerStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUpdateOrganizerRequest;
use App\Mail\ReviewStatusMail;
use App\Models\Organizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class OrganizerController extends Controller
{
    public function index(): Response
    {
        $organizers = Organizer::query()
            ->with('user:id,name,email')
            ->withCount('events')
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Organizer $organizer) => [
                'id' => $organizer->id,
                'name' => $organizer->name,
                'user' => $organizer->user->name,
                'email' => $organizer->user->email,
                'status' => $organizer->status->value,
                'eventsCount' => $organizer->events_count,
                'verifiedAt' => $organizer->verified_at?->toIso8601String(),
                'reviewNote' => $organizer->review_note,
                'documents' => collect($organizer->documents ?? [])->map(function (array|string $document, int $index) use ($organizer): array {
                    if (is_string($document)) {
                        return ['label' => $document, 'url' => $document];
                    }

                    return [
                        'label' => $document['label'] ?? 'Dokumen pendukung',
                        'url' => isset($document['path'])
                            ? route('admin.organizers.documents.show', [$organizer, $index])
                            : ($document['url'] ?? '#'),
                    ];
                })->values()->all(),
            ]);

        return Inertia::render('admin/organizers/index', [
            'organizers' => $organizers,
        ]);
    }

    public function update(AdminUpdateOrganizerRequest $request, Organizer $organizer, LogAudit $logAudit): RedirectResponse
    {
        $status = OrganizerStatus::from($request->validated('status'));

        $organizer->update([
            'status' => $status,
            'review_note' => $request->validated('review_note'),
            'verified_at' => $status === OrganizerStatus::Verified ? now() : null,
        ]);

        if ($status === OrganizerStatus::Rejected) {
            $organizer->user->forceFill(['role' => UserRole::Runner])->save();
        }

        $logAudit->handle($request->user(), 'organizer.reviewed', $organizer, [
            'status' => $status->value,
            'review_note' => $request->validated('review_note'),
        ]);

        $organizer->loadMissing('user');

        Mail::to($organizer->user->email)->queue(new ReviewStatusMail(
            recipientName: $organizer->user->name,
            reviewableName: $organizer->name,
            reviewableType: 'organizer',
            statusLabel: $status->label(),
            reviewNote: $request->validated('review_note'),
            dashboardUrl: in_array($status, [OrganizerStatus::Rejected, OrganizerStatus::Revision], true)
                ? route('organizer.apply')
                : route('eo.dashboard'),
        ));

        return back();
    }
}
