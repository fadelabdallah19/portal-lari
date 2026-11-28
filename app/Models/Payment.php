<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property string $gateway_ref
 * @property string|null $method
 * @property int $amount
 * @property PaymentStatus $status
 * @property array<string, mixed>|null $payload
 * @property Carbon|null $paid_at
 * @property-read Order $order
 */
#[Fillable(['order_id', 'gateway_ref', 'method', 'amount', 'status', 'payload', 'paid_at'])]
class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
