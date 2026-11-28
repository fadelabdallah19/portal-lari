<?php

namespace App\Actions\Checkout;

use App\Models\Category;
use App\Models\PriceTier;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ResolveCategoryPrice
{
    /**
     * Resolve the price tier that is active for the category on the given date.
     */
    public function handle(Category $category, ?Carbon $date = null): PriceTier
    {
        $today = ($date ?? Carbon::now())->copy()->startOfDay();

        $priceTier = $category->priceTiers()
            ->whereDate('starts_on', '<=', $today)
            ->whereDate('ends_on', '>=', $today)
            ->orderBy('price')
            ->first();

        if ($priceTier === null) {
            throw ValidationException::withMessages([
                'category_id' => 'Harga kategori ini belum dibuka untuk pendaftaran.',
            ]);
        }

        return $priceTier;
    }
}
