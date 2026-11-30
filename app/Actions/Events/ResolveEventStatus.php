<?php

namespace App\Actions\Events;

use App\Enums\EventCatalogStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\PriceTier;
use Illuminate\Support\Carbon;

class ResolveEventStatus
{
    public function handle(Event $event, int $remainingQuota): EventCatalogStatus
    {
        if ($event->start_at->isPast()) {
            return EventCatalogStatus::Finished;
        }

        if ($event->registration_close->copy()->endOfDay()->isPast()) {
            return EventCatalogStatus::Closed;
        }

        if ($remainingQuota <= 0) {
            return EventCatalogStatus::SoldOut;
        }

        $priceTiers = $event->categories->flatMap(
            fn (Category $category) => $category->priceTiers,
        );

        if ($priceTiers->isEmpty()) {
            return EventCatalogStatus::ComingSoon;
        }

        $today = Carbon::now()->startOfDay();

        $hasActiveTier = $priceTiers->contains(
            fn (PriceTier $priceTier) => $this->isActive($priceTier, $today),
        );

        if (! $hasActiveTier) {
            $hasFutureTier = $priceTiers->contains(
                fn (PriceTier $priceTier) => $priceTier->starts_on->gt($today),
            );

            return $hasFutureTier
                ? EventCatalogStatus::ComingSoon
                : EventCatalogStatus::Closed;
        }

        $hasActiveEarlyBird = $priceTiers->contains(
            fn (PriceTier $priceTier) => $priceTier->label === 'early_bird'
                && $this->isActive($priceTier, $today),
        );

        return $hasActiveEarlyBird
            ? EventCatalogStatus::EarlyBird
            : EventCatalogStatus::Open;
    }

    private function isActive(PriceTier $priceTier, Carbon $today): bool
    {
        return $priceTier->starts_on->lte($today)
            && $priceTier->ends_on->gte($today);
    }
}
