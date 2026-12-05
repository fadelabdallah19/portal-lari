<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Audit\LogAudit;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $role = $request->string('role')->trim()->toString();

        $role = in_array($role, [
            'internal',
            'all',
            UserRole::Runner->value,
            UserRole::Organizer->value,
            UserRole::Staff->value,
            UserRole::Admin->value,
        ], true) ? $role : 'internal';

        $internalRoles = [
            UserRole::Organizer->value,
            UserRole::Staff->value,
            UserRole::Admin->value,
        ];

        $users = User::query()
            ->with('organizer:id,user_id,status')
            ->when($role === 'internal', fn ($query) => $query
                ->whereIn('role', $internalRoles))
            ->when($role === 'runner', fn ($query) => $query
                ->where('role', UserRole::Runner->value))
            ->when(in_array($role, $internalRoles, true), fn ($query) => $query
                ->where('role', $role))
            ->when($search !== '', fn ($query) => $query
                ->where(fn ($innerQuery) => $innerQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'organizerStatus' => $user->organizer?->status->value,
                'createdAt' => $user->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
        ]);
    }

    public function update(AdminUpdateUserRequest $request, User $user, LogAudit $logAudit): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors([
                'role' => 'Kamu tidak bisa mengubah role akun sendiri.',
            ]);
        }

        if ($user->organizer()->where('status', '!=', 'rejected')->exists()) {
            return back()->withErrors([
                'role' => 'Role organizer dikelola melalui status verifikasi penyelenggara.',
            ]);
        }

        $role = UserRole::from($request->validated('role'));

        $user->forceFill(['role' => $role])->save();

        $logAudit->handle($request->user(), 'user.role_updated', $user, [
            'role' => $role->value,
        ]);

        return back();
    }
}
