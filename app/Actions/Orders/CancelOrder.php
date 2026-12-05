<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Order;
use App\Models\PromoCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelOrder
{
    /**
     * Cancel a pending order or mark a paid order as manually refunded.
     */
    public function handle(Order $order, bool $refund = false): void
    {
        DB::transaction(function () use ($order, $refund): void {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($refund) {
                if ($lockedOrder->status !== OrderStatus::Paid) {
                    throw ValidationException::withMessages([
                        'order' => 'Hanya order yang sudah dibayar yang dapat direfund.',
                    ]);
                }

                $lockedOrder->payments()
                    ->where('status', PaymentStatus::Paid)
                    ->update(['status' => PaymentStatus::Refunded]);

                $lockedOrder->update(['status' => OrderStatus::Cancelled]);
                $lockedOrder->registrations()->update(['status' => RegistrationStatus::Cancelled]);

                return;
            }

            if ($lockedOrder->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'order' => 'Hanya order yang masih menunggu pembayaran yang dapat dibatalkan.',
                ]);
            }

            $lockedOrder->update(['status' => OrderStatus::Cancelled]);
            $lockedOrder->registrations()->update(['status' => RegistrationStatus::Cancelled]);

            if ($lockedOrder->promo_code_id !== null) {
                PromoCode::query()
                    ->whereKey($lockedOrder->promo_code_id)
                    ->where('used', '>', 0)
                    ->decrement('used');
            }
        });
    }
}
