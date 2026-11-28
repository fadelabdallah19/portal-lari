<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Models\Order;
use App\Models\PromoCode;
use Illuminate\Support\Facades\DB;

class ExpirePendingOrders
{
    /**
     * Expire pending orders past their hold window and release quota.
     */
    public function handle(): int
    {
        $expiredCount = 0;

        Order::query()
            ->where('status', OrderStatus::Pending)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->select('id')
            ->chunkById(100, function ($orders) use (&$expiredCount): void {
                foreach ($orders as $order) {
                    $expired = DB::transaction(function () use ($order): bool {
                        $lockedOrder = Order::query()
                            ->whereKey($order->id)
                            ->lockForUpdate()
                            ->first();

                        if ($lockedOrder === null || $lockedOrder->status !== OrderStatus::Pending) {
                            return false;
                        }

                        $lockedOrder->update(['status' => OrderStatus::Expired]);
                        $lockedOrder->registrations()->update(['status' => RegistrationStatus::Expired]);

                        if ($lockedOrder->promo_code_id !== null) {
                            PromoCode::query()
                                ->whereKey($lockedOrder->promo_code_id)
                                ->where('used', '>', 0)
                                ->decrement('used');
                        }

                        return true;
                    });

                    if ($expired) {
                        $expiredCount++;
                    }
                }
            });

        return $expiredCount;
    }
}
