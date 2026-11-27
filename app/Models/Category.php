<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $event_id
 * @property int $distance_id
 * @property string $name
 * @property string $bib_prefix
 * @property int $next_bib
 * @property int $quota
 * @property int $min_age
 * @property int $cutoff_minutes
 * @property-read int $active_registrations_count
 * @property-read Distance $distance
 * @property-read Collection<int, PriceTier> $priceTiers
 * @property-read Collection<int, RacepackItem> $racepackItems
 */
#[Fillable(['event_id', 'distance_id', 'name', 'bib_prefix', 'next_bib', 'quota', 'min_age', 'cutoff_minutes'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Distance, $this>
     */
    public function distance(): BelongsTo
    {
        return $this->belongsTo(Distance::class);
    }

    /**
     * @return HasMany<PriceTier, $this>
     */
    public function priceTiers(): HasMany
    {
        return $this->hasMany(PriceTier::class);
    }

    /**
     * @return HasMany<RacepackItem, $this>
     */
    public function racepackItems(): HasMany
    {
        return $this->hasMany(RacepackItem::class);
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
