<?php

namespace App\Models;

use App\Enums\RacepackStatus;
use App\Enums\RegistrationStatus;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $user_id
 * @property int $event_id
 * @property int $category_id
 * @property int|null $rpc_slot_id
 * @property string $participant_name
 * @property string $participant_email
 * @property Carbon $birth_date
 * @property string $jersey_size
 * @property string|null $bib
 * @property int|null $finish_time_seconds
 * @property int|null $finish_rank
 * @property RegistrationStatus $status
 * @property RacepackStatus $racepack_status
 * @property int $price
 * @property string|null $proxy_name
 * @property Carbon|null $waiver_accepted_at
 * @property-read Order $order
 * @property-read User|null $user
 * @property-read Event $event
 * @property-read Category $category
 * @property-read RpcSlot|null $rpcSlot
 * @property-read Handover|null $handover
 */
#[Fillable([
    'order_id',
    'user_id',
    'event_id',
    'category_id',
    'rpc_slot_id',
    'participant_name',
    'participant_email',
    'birth_date',
    'jersey_size',
    'bib',
    'finish_time_seconds',
    'finish_rank',
    'status',
    'racepack_status',
    'price',
    'proxy_name',
    'waiver_accepted_at',
])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'racepack_status' => RacepackStatus::class,
            'birth_date' => 'date',
            'waiver_accepted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<RpcSlot, $this>
     */
    public function rpcSlot(): BelongsTo
    {
        return $this->belongsTo(RpcSlot::class);
    }

    /**
     * @return HasOne<Handover, $this>
     */
    public function handover(): HasOne
    {
        return $this->hasOne(Handover::class);
    }
}
