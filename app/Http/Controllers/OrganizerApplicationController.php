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
use Inertia\Inertia;
use Inertia\Response;

class OrganizerApplicationController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $this->ensureEligible($user);

        if ($user->organizer()->exists()) {
            return to_route('eo.events.index');
        }

        return Inertia::render('organizer/apply');
    }

    public function store(OrganizerApplicationRequest $request, LogAudit $logAudit): RedirectResponse
    {
        $user = $request->user();
        $this->ensureEligible($user);

        if ($user->organizer()->exists()) {
            return to_route('eo.events.index');
        }

        $data = $request->validated();
        $documents = [];

        foreach ([
            'community_document' => 'SK/akta komunitas',
            'tax_document' => 'NPWP',
            'identity_document' => 'KTP penanggung jawab',
        ] as $field => $label) {
            $file = $request->file($field);
            abort_unless($file !== null, 422);
            $documents[] = [
                'label' => $label,
                'path' => $file->store('organizer-documents'),
            ];
        }

        if (filled($data['document_url'] ?? null)) {
            $documents[] = ['label' => 'Dokumen tambahan', 'url' => $data['document_url']];
        }

        $organizer = Organizer::query()->create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'status' => OrganizerStatus::Pending,
            'documents' => $documents,
        ]);

        $user->forceFill(['role' => UserRole::Organizer])->save();

        $logAudit->handle($user, 'organizer.applied', $organizer, [
            'name' => $organizer->name,
        ]);

        return to_route('eo.events.index')->with(
            'status',
            'Pengajuan organizer berhasil dikirim. Tunggu verifikasi admin sebelum membuat event.',
        );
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
