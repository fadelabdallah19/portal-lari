<?php

namespace App\Models;

use App\Enums\StaffRequestStatus;
use Database\Factories\StaffRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $event_id
 * @property int $requested_by
 * @property int|null $user_id
 * @property string $name
 * @property string $email
 * @property string $desk
 * @property StaffRequestStatus $status
 * @property int|null $reviewed_by
 * @property string|null $review_note
 * @property Carbon|null $reviewed_at
 * @property-read Event $event
 * @property-read User $requester
 * @property-read User|null $user
 * @property-read User|null $reviewer
 */
#[Fillable(['event_id', 'requested_by', 'user_id', 'name', 'email', 'desk', 'status', 'reviewed_by', 'review_note', 'reviewed_at'])]
class StaffRequest extends Model
{
    /** @use HasFactory<StaffRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => StaffRequestStatus::class,
            'reviewed_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
