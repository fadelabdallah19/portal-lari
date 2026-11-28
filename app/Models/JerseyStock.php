<?php

namespace App\Models;

use Database\Factories\JerseyStockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $event_id
 * @property string $size
 * @property int $prepared
 * @property-read Event $event
 */
#[Fillable(['event_id', 'size', 'prepared'])]
class JerseyStock extends Model
{
    /** @use HasFactory<JerseyStockFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
