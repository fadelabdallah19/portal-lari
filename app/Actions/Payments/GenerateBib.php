<?php

namespace App\Actions\Payments;

use App\Models\Category;
use App\Models\Registration;

class GenerateBib
{
    /**
     * Generate the next sequential BIB for a registration's category.
     */
    public function handle(Registration $registration): string
    {
        $category = Category::query()
            ->whereKey($registration->category_id)
            ->lockForUpdate()
            ->firstOrFail();

        $number = max(1, (int) $category->next_bib);

        do {
            $bib = $category->bib_prefix.'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $exists = Registration::query()
                ->where('event_id', $registration->event_id)
                ->where('bib', $bib)
                ->exists();
            $number++;
        } while ($exists);

        $category->update(['next_bib' => $number]);

        return $bib;
    }
}
