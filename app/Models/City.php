<?php

namespace App\Models;

use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 */
#[Fillable(['name'])]
class City extends Model
{
    /** @use HasFactory<CityFactory> */
    use HasFactory;

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Get the IANA timezone identifier for the city.
     */
    public function timezone(): string
    {
        return match (Str::lower($this->name)) {
            'denpasar', 'makassar' => 'Asia/Makassar',
            'jayapura' => 'Asia/Jayapura',
            default => 'Asia/Jakarta',
        };
    }
}
