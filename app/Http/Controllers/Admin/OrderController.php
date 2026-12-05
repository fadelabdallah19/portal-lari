<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Audit\LogAudit;
use App\Actions\Orders\CancelOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        $status = in_array($status, array_map(fn (OrderStatus $case) => $case->value, OrderStatus::cases()), true)
            ? $status
            : '';

        $orders = Order::query()
            ->with([
                'user:id,name,email',
                'registrations.event:id,name',
                'payments',
            ])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($innerQuery) use ($search): void {
                    $innerQuery->where('code', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('registrations.event', fn ($eventQuery) => $eventQuery
                            ->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'code' => $order->code,
                'status' => $order->status->value,
                'total' => $order->total,
                'user' => $order->user?->name,
                'email' => $order->user?->email,
                'event' => $order->registrations->first()?->event?->name,
                'participants' => $order->registrations->count(),
                'paidAt' => $order->payments
                    ->firstWhere('status', PaymentStatus::Paid)?->paid_at?->toIso8601String(),
                'createdAt' => $order->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/orders', [
            'orders' => $orders,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
            'statuses' => array_map(fn (OrderStatus $case) => $case->value, OrderStatus::cases()),
        ]);
    }

    public function cancel(Order $order, CancelOrder $cancelOrder, LogAudit $logAudit): RedirectResponse
    {
        $cancelOrder->handle($order);

        $logAudit->handle(request()->user(), 'order.cancelled', $order, [
            'status' => OrderStatus::Cancelled->value,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Order berhasil dibatalkan.',
        ]);

        return back();
    }

    public function refund(Order $order, CancelOrder $cancelOrder, LogAudit $logAudit): RedirectResponse
    {
        $cancelOrder->handle($order, refund: true);

        $logAudit->handle(request()->user(), 'order.refunded', $order, [
            'status' => OrderStatus::Cancelled->value,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Order ditandai sebagai refund manual.',
        ]);

        return back();
    }
}
