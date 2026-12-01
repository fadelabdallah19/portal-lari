<?php

namespace App\Models;

use App\Enums\OrganizerStatus;
use Database\Factories\OrganizerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property OrganizerStatus $status
 * @property array<int, string|array{label?: string, url?: string, path?: string}>|null $documents
 * @property string|null $review_note
 * @property Carbon|null $verified_at
 */
#[Fillable(['user_id', 'name', 'status', 'documents', 'review_note', 'verified_at'])]
class Organizer extends Model
{
    /** @use HasFactory<OrganizerFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => OrganizerStatus::class,
            'documents' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
