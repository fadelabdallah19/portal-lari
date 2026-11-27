<?php

namespace App\Models;

use Database\Factories\DistanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $km
 */
#[Fillable(['code', 'km'])]
class Distance extends Model
{
    /** @use HasFactory<DistanceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'km' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }
}
