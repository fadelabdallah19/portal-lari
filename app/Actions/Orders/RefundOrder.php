<?php

namespace App\Actions\Orders;

use App\Actions\Audit\LogAudit;
use App\Actions\Payments\RefundMidtransPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

class RefundOrder
{
    public function __construct(
        private CancelOrder $cancelOrder,
        private LogAudit $logAudit,
        private RefundMidtransPayment $refundMidtransPayment,
    ) {}

    /**
     * Refund a paid order through Midtrans when applicable, then update local state.
     */
    public function handle(Order $order, User $actor): void
    {
        $order->loadMissing('payments');

        $midtransPayment = $order->status === OrderStatus::Paid
            ? $order->payments->first(fn (Payment $payment): bool => $payment->status === PaymentStatus::Paid
                && $payment->gateway_ref === $order->code)
            : null;

        if (
            $midtransPayment !== null
            && trim((string) config('payments.midtrans.server_key')) !== ''
        ) {
            $this->refundMidtransPayment->handle($midtransPayment);
        }

        $this->cancelOrder->handle($order, refund: true);

        $this->logAudit->handle($actor, 'order.refunded', $order, [
            'status' => OrderStatus::Cancelled->value,
        ]);
    }
}
