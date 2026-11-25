<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
    'status',
    'price',
    'proxy_name',
    'waiver_accepted_at',
])]
class Registration extends Model
{
    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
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
