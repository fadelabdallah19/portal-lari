<?php

namespace App\Models;

use App\Enums\ReceiverType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'client_uuid',
    'registration_id',
    'staff_id',
    'desk',
    'receiver_type',
    'receiver_name',
    'proof_path',
    'handed_at',
    'synced_offline',
])]
class Handover extends Model
{
    protected function casts(): array
    {
        return [
            'receiver_type' => ReceiverType::class,
            'handed_at' => 'datetime',
            'synced_offline' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
