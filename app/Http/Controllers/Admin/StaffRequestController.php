<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Audit\LogAudit;
use App\Actions\Teams\CreateTeam;
use App\Enums\OrganizerStatus;
use App\Enums\StaffRequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewStaffRequestRequest;
use App\Models\StaffAssignment;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StaffRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->trim()->toString();

        $status = in_array($status, [
            'pending',
            'approved',
            'rejected',
            'all',
        ], true) ? $status : 'pending';

        $staffRequests = StaffRequest::query()
            ->with([
                'event:id,name,slug',
                'requester:id,name,email',
                'user:id,name,email,role',
                'reviewer:id,name',
            ])
            ->when($status !== 'all', fn ($query) => $query
                ->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (StaffRequest $staffRequest): array => [
                'id' => $staffRequest->id,
                'event' => $staffRequest->event->name,
                'requester' => $staffRequest->requester->name,
                'requesterEmail' => $staffRequest->requester->email,
                'user' => $staffRequest->user?->name,
                'name' => $staffRequest->name,
                'email' => $staffRequest->email,
                'desk' => $staffRequest->desk,
                'status' => $staffRequest->status->value,
                'reviewNote' => $staffRequest->review_note,
                'reviewer' => $staffRequest->reviewer?->name,
                'reviewedAt' => $staffRequest->reviewed_at?->toIso8601String(),
                'createdAt' => $staffRequest->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/staff-requests/index', [
            'requests' => $staffRequests,
            'filters' => [
                'status' => $status,
            ],
            'statuses' => array_map(fn (StaffRequestStatus $case) => $case->value, StaffRequestStatus::cases()),
        ]);
    }

    public function approve(Request $request, StaffRequest $staffRequest, LogAudit $logAudit, CreateTeam $createTeam): RedirectResponse
    {
        if ($staffRequest->status !== StaffRequestStatus::Pending) {
            return back()->withErrors(['request' => 'Pengajuan ini sudah diproses.']);
        }

        $createdUser = false;
        $staffEmail = $staffRequest->email;
        $admin = $request->user();

        DB::transaction(function () use ($staffRequest, &$createdUser, $logAudit, $admin, $createTeam): void {
            $user = $staffRequest->user;

            if ($user === null) {
                $user = User::query()->where('email', $staffRequest->email)->first();
            }

            if ($user !== null) {
                if ($user->role === UserRole::Admin) {
                    throw ValidationException::withMessages([
                        'request' => 'Email ini terdaftar sebagai admin platform.',
                    ]);
                }

                if ($user->role === UserRole::Organizer && $user->organizer?->status !== OrganizerStatus::Rejected) {
                    throw ValidationException::withMessages([
                        'request' => 'Email ini terdaftar sebagai penyelenggara aktif.',
                    ]);
                }

                $user->forceFill(['role' => UserRole::Staff])->save();
            } else {
                $user = User::query()->create([
                    'name' => $staffRequest->name,
                    'email' => $staffRequest->email,
                    'password' => Str::password(32),
                ]);

                $user->forceFill([
                    'role' => UserRole::Staff,
                    'email_verified_at' => now(),
                ])->save();

                $createTeam->handle($user, $user->name."'s Team", isPersonal: true);

                $createdUser = true;
            }

            $staffRequest->update([
                'status' => StaffRequestStatus::Approved,
                'user_id' => $user->id,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_note' => null,
            ]);

            StaffAssignment::query()->updateOrCreate(
                [
                    'event_id' => $staffRequest->event_id,
                    'user_id' => $user->id,
                ],
                [
                    'desk' => $staffRequest->desk,
                ],
            );

            $logAudit->handle($admin, 'staff_request.approved', $staffRequest, [
                'event_id' => $staffRequest->event_id,
                'user_id' => $user->id,
                'desk' => $staffRequest->desk,
            ]);
        });

        if ($createdUser) {
            Password::sendResetLink(['email' => $staffEmail]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Petugas RPC disetujui dan ditugaskan ke event.',
        ]);

        return back();
    }

    public function reject(ReviewStaffRequestRequest $request, StaffRequest $staffRequest, LogAudit $logAudit): RedirectResponse
    {
        if ($staffRequest->status !== StaffRequestStatus::Pending) {
            return back()->withErrors(['request' => 'Pengajuan ini sudah diproses.']);
        }

        $reviewNote = $request->validated('review_note');

        $staffRequest->update([
            'status' => StaffRequestStatus::Rejected,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $reviewNote,
        ]);

        $logAudit->handle($request->user(), 'staff_request.rejected', $staffRequest, [
            'event_id' => $staffRequest->event_id,
            'email' => $staffRequest->email,
            'review_note' => $reviewNote,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan petugas RPC ditolak.',
        ]);

        return back();
    }
}
