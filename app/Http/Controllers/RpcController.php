<?php

namespace App\Http\Controllers;

use App\Actions\Audit\LogAudit;
use App\Actions\Tickets\TicketQrPayload;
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
use Inertia\Inertia;
use Inertia\Response;

class RpcController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $events = $user->role === UserRole::Admin
            ? Event::query()->orderBy('start_at')->get(['id', 'name', 'start_at', 'venue'])
            : $user->staffAssignments()
                ->with('event:id,name,start_at,venue')
                ->get()
                ->pluck('event')
                ->filter()
                ->values();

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
        $event = Event::query()->findOrFail($request->validated('event_id'));
        $this->ensureAssigned($request->user(), $event);

        $registration = $ticketQrPayload->verify($request->validated('qr_payload'), $event);

        if ($registration === null) {
            return response()->json([
                'status' => 'invalid',
                'message' => 'QR tidak valid untuk event ini.',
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
        ]);
    }

    public function handover(RpcHandoverRequest $request, TicketQrPayload $ticketQrPayload, LogAudit $logAudit): JsonResponse
    {
        $event = Event::query()->findOrFail($request->validated('event_id'));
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
            $event = Event::query()->find($item['event_id']);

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
            return [
                'body' => [
                    'status' => 'already_handed_over',
                    'message' => 'Race pack sudah pernah diambil.',
                    'registration' => $this->registrationPayload($registration),
                    'handover' => $this->handoverPayload($existing),
                ],
                'status_code' => 409,
            ];
        }

        $proofPath = $proof?->store('handover-proofs', 'public');

        try {
            $handover = DB::transaction(fn (): Handover => Handover::query()->create([
                'client_uuid' => $data['client_uuid'] ?? null,
                'registration_id' => $registration->id,
                'staff_id' => $staff->id,
                'desk' => $data['desk'],
                'receiver_type' => $data['receiver_type'],
                'receiver_name' => $data['receiver_name'],
                'proof_path' => $proofPath,
                'handed_at' => Carbon::parse($data['handed_at'] ?? now()),
                'synced_offline' => $syncedOffline,
            ]));
        } catch (QueryException) {
            $handover = Handover::query()->where('registration_id', $registration->id)->firstOrFail();

            return [
                'body' => [
                    'status' => 'already_handed_over',
                    'message' => 'Race pack sudah pernah diambil.',
                    'registration' => $this->registrationPayload($registration),
                    'handover' => $this->handoverPayload($handover),
                ],
                'status_code' => 409,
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
        $registration->loadMissing(['event', 'category']);

        return [
            'id' => $registration->id,
            'name' => $registration->participant_name,
            'bib' => $registration->bib,
            'category' => $registration->category->name,
            'event' => $registration->event->name,
            'status' => $registration->status->value,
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
