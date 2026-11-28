<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class LogAudit
{
    /**
     * Record an audit trail entry for an important domain action.
     *
     * @param  array<string, mixed>  $meta
     */
    public function handle(
        ?User $user,
        string $action,
        ?Model $subject = null,
        array $meta = [],
        ?string $ipAddress = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'meta' => $meta,
            'ip_address' => $ipAddress,
        ]);
    }
}
