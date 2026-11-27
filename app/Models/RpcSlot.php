<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Database\Factories\RpcSlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $event_id
 * @property Carbon $start_at
 * @property Carbon $end_at
 * @property string $location
 * @property int $capacity
 * @property-read int $active_registrations_count
 */
#[Fillable(['event_id', 'start_at', 'end_at', 'location', 'capacity'])]
class RpcSlot extends Model
{
    /** @use HasFactory<RpcSlotFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function activeRegistrations(): HasMany
    {
        return $this->registrations()
            ->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::Paid]);
    }
}
