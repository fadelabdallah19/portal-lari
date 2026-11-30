<?php

namespace App\Models;

use App\Enums\ReceiverType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $client_uuid
 * @property int $registration_id
 * @property int $staff_id
 * @property string $desk
 * @property ReceiverType $receiver_type
 * @property string $receiver_name
 * @property string|null $proof_path
 * @property array<int, string>|null $items_checked
 * @property Carbon $handed_at
 * @property bool $synced_offline
 * @property-read Registration $registration
 * @property-read User $staff
 */
#[Fillable([
    'client_uuid',
    'registration_id',
    'staff_id',
    'desk',
    'receiver_type',
    'receiver_name',
    'proof_path',
    'items_checked',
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
            'items_checked' => 'array',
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
