<?php

namespace App\Http\Controllers;

use App\Actions\Audit\LogAudit;
use App\Actions\Orders\CancelOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function cancel(Request $request, Order $order, CancelOrder $cancelOrder, LogAudit $logAudit): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $cancelOrder->handle($order);

        $logAudit->handle($request->user(), 'order.cancelled', $order, [
            'status' => OrderStatus::Cancelled->value,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Order berhasil dibatalkan.',
        ]);

        return to_route('tickets.index');
    }
}
