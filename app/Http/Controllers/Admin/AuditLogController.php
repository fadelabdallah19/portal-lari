<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $logs = AuditLog::query()
            ->with(['user:id,name,email', 'subject'])
            ->when(filled($filters['action'] ?? null), fn ($query) => $query
                ->where('action', $filters['action']))
            ->when(filled($filters['search'] ?? null), function ($query) use ($filters): void {
                $search = $filters['search'];

                $query->where(function ($innerQuery) use ($search): void {
                    $innerQuery->where('action', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'user' => $log->user?->name,
                'email' => $log->user?->email,
                'subjectType' => $log->subject_type === null
                    ? null
                    : class_basename($log->subject_type),
                'subjectId' => $log->subject_id,
                'meta' => $log->meta,
                'ipAddress' => $log->ip_address,
                'createdAt' => $log->created_at->toIso8601String(),
            ]);

        return Inertia::render('admin/audit-logs', [
            'logs' => $logs,
            'filters' => [
                'action' => $filters['action'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
            'actions' => AuditLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
        ]);
    }
}
