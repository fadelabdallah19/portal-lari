<?php

namespace App\Http\Controllers;

use App\Actions\Audit\LogAudit;
use App\Enums\OrganizerStatus;
use App\Enums\UserRole;
use App\Http\Requests\OrganizerApplicationRequest;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrganizerApplicationController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $this->ensureEligible($user);

        $organizer = $user->organizer;
        $canEditApplication = in_array(
            $organizer?->status,
            [OrganizerStatus::Revision, OrganizerStatus::Rejected],
            true,
        );

        if ($organizer !== null && ! $canEditApplication) {
            return to_route('eo.events.index');
        }

        $additionalDocument = $canEditApplication
            ? collect($organizer->documents ?? [])->first(
                fn (string|array $document): bool => is_array($document)
                    && ($document['label'] ?? null) === 'Dokumen tambahan',
            )
            : null;

        return Inertia::render('organizer/apply', [
            'organizer' => $organizer === null ? null : [
                'name' => $organizer->name,
                'status' => $organizer->status->value,
                'reviewNote' => $organizer->review_note,
                'documentUrl' => is_array($additionalDocument)
                    ? ($additionalDocument['url'] ?? null)
                    : null,
            ],
        ]);
    }

    public function store(OrganizerApplicationRequest $request, LogAudit $logAudit): RedirectResponse
    {
        $user = $request->user();
        $this->ensureEligible($user);

        $organizer = $user->organizer;
        $canEditApplication = in_array(
            $organizer?->status,
            [OrganizerStatus::Revision, OrganizerStatus::Rejected],
            true,
        );

        if ($organizer !== null && ! $canEditApplication) {
            return to_route('eo.events.index');
        }

        $data = $request->validated();
        $documents = $organizer->documents ?? [];

        foreach ([
            'community_document' => 'SK/akta komunitas',
            'tax_document' => 'NPWP',
            'identity_document' => 'KTP penanggung jawab',
        ] as $field => $label) {
            $file = $request->file($field);

            if ($file === null) {
                continue;
            }

            $path = $file->store('organizer-documents');

            if (! is_string($path)) {
                throw ValidationException::withMessages([
                    $field => 'Dokumen gagal diunggah. Silakan coba lagi.',
                ]);
            }

            $documentIndex = $this->findDocumentIndex($documents, $label);
            $newDocument = [
                'label' => $label,
                'path' => $path,
            ];

            if ($documentIndex === null) {
                $documents[] = $newDocument;

                continue;
            }

            $existingDocument = $documents[$documentIndex];
            $oldPath = is_array($existingDocument)
                ? ($existingDocument['path'] ?? null)
                : null;

            if (is_string($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }

            $documents[$documentIndex] = $newDocument;
        }

        $additionalIndex = $this->findDocumentIndex($documents, 'Dokumen tambahan');

        if (filled($data['document_url'] ?? null)) {
            $additionalDocument = [
                'label' => 'Dokumen tambahan',
                'url' => $data['document_url'],
            ];

            if ($additionalIndex === null) {
                $documents[] = $additionalDocument;
            } else {
                $documents[$additionalIndex] = $additionalDocument;
            }
        } elseif ($additionalIndex !== null) {
            array_splice($documents, $additionalIndex, 1);
        }

        if ($organizer === null) {
            $organizer = Organizer::query()->create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'status' => OrganizerStatus::Pending,
                'documents' => $documents,
            ]);
            $auditAction = 'organizer.applied';
            $message = 'Pengajuan organizer berhasil dikirim. Tunggu verifikasi admin sebelum membuat event.';
        } else {
            $organizer->update([
                'name' => $data['name'],
                'status' => OrganizerStatus::Pending,
                'documents' => $documents,
                'review_note' => null,
                'verified_at' => null,
            ]);
            $auditAction = 'organizer.resubmitted';
            $message = 'Pengajuan organizer berhasil diperbarui. Tunggu verifikasi ulang dari admin.';
        }

        $user->forceFill(['role' => UserRole::Organizer])->save();

        $logAudit->handle($user, $auditAction, $organizer, [
            'name' => $organizer->name,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('eo.events.index');
    }

    /**
     * @param  array<int, string|array{label?: string, url?: string, path?: string}>  $documents
     */
    private function findDocumentIndex(array $documents, string $label): ?int
    {
        foreach ($documents as $index => $document) {
            if (is_array($document) && ($document['label'] ?? null) === $label) {
                return $index;
            }
        }

        return null;
    }

    private function ensureEligible(User $user): void
    {
        $role = $user->role ?? UserRole::Runner;

        abort_if(
            in_array($role, [UserRole::Admin, UserRole::Staff], true),
            403,
        );
    }
}
