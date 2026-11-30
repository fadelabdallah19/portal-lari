<?php

namespace App\Http\Controllers;

use App\Actions\Audit\LogAudit;
use App\Actions\Tickets\TicketQrPayload;
use App\Enums\RacepackStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Http\Requests\RpcHandoverRequest;
use App\Http\Requests\RpcScanRequest;
use App\Http\Requests\RpcSyncRequest;
use App\Models\Event;
use App\Models\Handover;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class RpcController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $events = Event::query()
            ->when($user->role !== UserRole::Admin, fn ($query) => $query
                ->whereHas('staffAssignments', fn ($staffQuery) => $staffQuery
                    ->where('user_id', $user->id)))
            ->orderBy('start_at')
            ->get(['id', 'name', 'start_at', 'venue']);

        return Inertia::render('rpc/index', [
            'events' => $events->map(fn (Event $event) => [
                'id' => $event->id,
                'name' => $event->name,
                'startAt' => $event->start_at->toIso8601String(),
                'venue' => $event->venue,
            ])->values()->all(),
        ]);
    }

    public function scan(RpcScanRequest $request, TicketQrPayload $ticketQrPayload): JsonResponse
    {
        $event = Event::query()->findOrFail((int) $request->validated('event_id'));
        $this->ensureAssigned($request->user(), $event);

        $qrPayload = $request->validated('qr_payload');
        $registration = filled($qrPayload)
            ? $ticketQrPayload->verify($qrPayload, $event)
            : $this->findRegistrationByLookup($event, $request->validated('lookup'));

        if ($registration === null) {
            return response()->json([
                'status' => 'invalid',
                'message' => filled($request->validated('lookup'))
                    ? 'Peserta tidak ditemukan atau hasil pencarian lebih dari satu.'
                    : 'QR tidak valid untuk event ini.',
            ], 422);
        }

        if ($registration->status !== RegistrationStatus::Paid) {
            return response()->json([
                'status' => 'invalid',
                'message' => 'Peserta belum menyelesaikan pembayaran.',
                'registration' => $this->registrationPayload($registration),
            ], 422);
        }

        $handover = $registration->handover;

        return response()->json([
            'status' => $handover === null ? 'ready' : 'already_handed_over',
            'registration' => $this->registrationPayload($registration),
            'handover' => $handover === null ? null : $this->handoverPayload($handover),
            'qrPayload' => $ticketQrPayload->handle($registration),
        ]);
    }

    public function handover(RpcHandoverRequest $request, TicketQrPayload $ticketQrPayload, LogAudit $logAudit): JsonResponse
    {
        $event = Event::query()->findOrFail((int) $request->validated('event_id'));
        $this->ensureAssigned($request->user(), $event);

        $registration = $ticketQrPayload->verify($request->validated('qr_payload'), $event);

        if ($registration === null || $registration->id !== (int) $request->validated('registration_id')) {
            return response()->json([
                'status' => 'invalid',
                'message' => 'QR tidak valid atau tidak sesuai dengan peserta.',
            ], 422);
        }

        $result = $this->storeHandover(
            $registration,
            $request->validated(),
            $request->user(),
            false,
            $logAudit,
            $request->file('proof'),
        );

        return response()->json($result['body'], $result['status_code']);
    }

    public function sync(RpcSyncRequest $request, TicketQrPayload $ticketQrPayload, LogAudit $logAudit): JsonResponse
    {
        $results = [];

        foreach ($request->validated('items') as $index => $item) {
            $event = Event::query()->find((int) $item['event_id']);

            if ($event === null || ! $this->isAssigned($request->user(), $event)) {
                $results[] = ['index' => $index, 'status' => 'forbidden', 'message' => 'Petugas tidak ditugaskan pada event ini.'];

                continue;
            }

            $registration = $ticketQrPayload->verify($item['qr_payload'], $event);

            if ($registration === null || $registration->id !== (int) $item['registration_id']) {
                $results[] = ['index' => $index, 'status' => 'invalid', 'message' => 'QR tidak valid.'];

                continue;
            }

            $result = $this->storeHandover($registration, $item, $request->user(), true, $logAudit);
            $results[] = ['index' => $index, ...$result['body']];
        }

        return response()->json(['results' => $results]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{body: array<string, mixed>, status_code: int}
     */
    private function storeHandover(
        Registration $registration,
        array $data,
        User $staff,
        bool $syncedOffline,
        LogAudit $logAudit,
        ?UploadedFile $proof = null,
    ): array {
        if ($registration->status !== RegistrationStatus::Paid) {
            return [
                'body' => ['status' => 'invalid', 'message' => 'Peserta belum menyelesaikan pembayaran.'],
                'status_code' => 422,
            ];
        }

        $existing = Handover::query()
            ->where('registration_id', $registration->id)
            ->first();

        if ($existing === null && filled($data['client_uuid'] ?? null)) {
            $existing = Handover::query()->where('client_uuid', $data['client_uuid'])->first();
        }

        if ($existing !== null) {
            $wasAlreadySynced = $syncedOffline
                && $existing->registration_id === $registration->id
                && filled($data['client_uuid'] ?? null)
                && $existing->client_uuid === $data['client_uuid'];

            return [
                'body' => [
                    'status' => $wasAlreadySynced ? 'already_synced' : 'already_handed_over',
                    'message' => $wasAlreadySynced ? 'Serah terima ini sudah tersinkron.' : 'Race pack sudah pernah diambil.',
                    'registration' => $this->registrationPayload($existing->registration),
                    'handover' => $this->handoverPayload($existing),
                ],
                'status_code' => $wasAlreadySynced ? 200 : 409,
            ];
        }

        $allowedItems = $registration->category->racepackItems()->pluck('name')->all();
        $checkedItems = array_values(array_unique($data['items_checked'] ?? []));

        if (array_diff($allowedItems, $checkedItems) !== [] || array_diff($checkedItems, $allowedItems) !== []) {
            return [
                'body' => ['status' => 'invalid', 'message' => 'Periksa semua item race pack sebelum konfirmasi.'],
                'status_code' => 422,
            ];
        }

        $proofPath = $proof?->store('handover-proofs');
        $proofPath = is_string($proofPath) ? $proofPath : null;

        try {
            $handover = DB::transaction(function () use ($registration, $staff, $data, $proofPath, $checkedItems, $syncedOffline): Handover {
                $handover = Handover::query()->create([
                    'client_uuid' => $data['client_uuid'] ?? null,
                    'registration_id' => $registration->id,
                    'staff_id' => $staff->id,
                    'desk' => $data['desk'],
                    'receiver_type' => $data['receiver_type'],
                    'receiver_name' => $data['receiver_name'],
                    'proof_path' => $proofPath,
                    'items_checked' => $checkedItems,
                    'handed_at' => Carbon::parse($data['handed_at'] ?? now()),
                    'synced_offline' => $syncedOffline,
                ]);
                $registration->update(['racepack_status' => RacepackStatus::Collected]);

                return $handover;
            });
        } catch (QueryException $exception) {
            if ($proofPath !== null) {
                Storage::disk('local')->delete($proofPath);
            }

            $handover = Handover::query()
                ->where('registration_id', $registration->id)
                ->when(filled($data['client_uuid'] ?? null), fn ($query) => $query
                    ->orWhere('client_uuid', $data['client_uuid']))
                ->first();

            if ($handover === null) {
                throw $exception;
            }

            $wasAlreadySynced = $syncedOffline
                && $handover->registration_id === $registration->id
                && filled($data['client_uuid'] ?? null)
                && $handover->client_uuid === $data['client_uuid'];

            return [
                'body' => [
                    'status' => $wasAlreadySynced ? 'already_synced' : 'already_handed_over',
                    'message' => $wasAlreadySynced ? 'Serah terima ini sudah tersinkron.' : 'Race pack sudah pernah diambil.',
                    'registration' => $this->registrationPayload($handover->registration),
                    'handover' => $this->handoverPayload($handover),
                ],
                'status_code' => $wasAlreadySynced ? 200 : 409,
            ];
        }

        $logAudit->handle($staff, 'handover.created', $handover, [
            'registration_id' => $registration->id,
            'event_id' => $registration->event_id,
            'desk' => $handover->desk,
            'synced_offline' => $syncedOffline,
        ]);

        return [
            'body' => [
                'status' => 'handed_over',
                'message' => 'Serah terima race pack berhasil dicatat.',
                'registration' => $this->registrationPayload($registration),
                'handover' => $this->handoverPayload($handover),
            ],
            'status_code' => 200,
        ];
    }

    private function ensureAssigned(User $user, Event $event): void
    {
        abort_unless($this->isAssigned($user, $event), 403);
    }

    private function findRegistrationByLookup(Event $event, ?string $lookup): ?Registration
    {
        if (blank($lookup)) {
            return null;
        }

        $matches = $event->registrations()
            ->where('status', RegistrationStatus::Paid)
            ->where(function ($query) use ($lookup): void {
                $query->where('bib', $lookup)
                    ->orWhere('participant_name', 'like', '%'.$lookup.'%');
            })
            ->limit(2)
            ->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    private function isAssigned(User $user, Event $event): bool
    {
        return $user->role === UserRole::Admin
            || $event->staffAssignments()->where('user_id', $user->id)->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationPayload(Registration $registration): array
    {
        $registration->loadMissing(['event', 'category.racepackItems']);

        return [
            'id' => $registration->id,
            'name' => $registration->participant_name,
            'bib' => $registration->bib,
            'category' => $registration->category->name,
            'event' => $registration->event->name,
            'status' => $registration->status->value,
            'racepackItems' => $registration->category->racepackItems->pluck('name')->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function handoverPayload(Handover $handover): array
    {
        return [
            'desk' => $handover->desk,
            'receiverType' => $handover->receiver_type->value,
            'receiverName' => $handover->receiver_name,
            'handedAt' => $handover->handed_at->toIso8601String(),
            'syncedOffline' => $handover->synced_offline,
        ];
    }
}
