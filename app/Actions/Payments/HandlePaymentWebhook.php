<?php

namespace App\Actions\Payments;

use App\Actions\Audit\LogAudit;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Mail\RegistrationPaid;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class HandlePaymentWebhook
{
    public function __construct(
        private GenerateBib $generateBib,
        private LogAudit $logAudit,
    ) {}

    /**
     * Process a payment gateway callback idempotently.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload): Payment
    {
        $data = validator($payload, [
            'order_code' => ['required', 'string', 'max:32'],
            'gateway_ref' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:0'],
            'method' => ['nullable', 'string', 'max:50'],
            'transaction_id' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:pending,paid,failed,expired,refunded'],
            'paid_at' => ['nullable', 'date'],
        ])->validate();

        $shouldNotify = false;

        $payment = DB::transaction(function () use ($data, &$shouldNotify): Payment {
            $order = Order::query()
                ->where('code', $data['order_code'])
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                throw ValidationException::withMessages([
                    'order_code' => 'Order tidak ditemukan.',
                ]);
            }

            $status = PaymentStatus::from($data['status'] ?? PaymentStatus::Paid->value);
            $existingPayment = Payment::query()
                ->where('gateway_ref', $data['gateway_ref'])
                ->first();

            if ($existingPayment !== null) {
                if ($existingPayment->order_id !== $order->id) {
                    throw ValidationException::withMessages([
                        'gateway_ref' => 'Referensi pembayaran sudah digunakan oleh order lain.',
                    ]);
                }

                if ($existingPayment->status === PaymentStatus::Paid || $status !== PaymentStatus::Paid) {
                    return $existingPayment;
                }

                $this->ensureAmountMatches($order, (int) $data['amount']);
                $this->ensureOrderIsPayable($order);

                $existingPayment->update([
                    'method' => $data['method'] ?? $existingPayment->method,
                    'amount' => $data['amount'],
                    'status' => $status,
                    'payload' => $data,
                    'paid_at' => $data['paid_at'] ?? now(),
                ]);

                $this->markOrderPaid($order);
                $shouldNotify = true;

                return $existingPayment;
            }

            $this->ensureAmountMatches($order, (int) $data['amount']);

            if ($status === PaymentStatus::Paid) {
                $this->ensureOrderIsPayable($order);
            }

            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'gateway_ref' => $data['gateway_ref'],
                'method' => $data['method'] ?? null,
                'amount' => $data['amount'],
                'status' => $status,
                'payload' => $data,
                'paid_at' => $status === PaymentStatus::Paid
                    ? ($data['paid_at'] ?? now())
                    : null,
            ]);

            if ($status !== PaymentStatus::Paid) {
                return $payment;
            }

            $this->markOrderPaid($order);
            $shouldNotify = true;

            return $payment;
        });

        $payment->load('order.registrations.event');

        if ($payment->status === PaymentStatus::Paid && $shouldNotify) {
            $this->logAudit->handle(
                $payment->order->user,
                'payment.paid',
                $payment,
                ['order_id' => $payment->order_id, 'gateway_ref' => $payment->gateway_ref],
            );

            $payment->order->registrations
                ->each(fn (Registration $registration) => Mail::to($registration->participant_email)
                    ->queue(new RegistrationPaid($registration)));
        }

        return $payment;
    }

    private function ensureAmountMatches(Order $order, int $amount): void
    {
        if ($amount !== $order->total) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran tidak sesuai dengan total order.',
            ]);
        }
    }

    private function ensureOrderIsPayable(Order $order): void
    {
        if (
            in_array($order->status, [OrderStatus::Expired, OrderStatus::Cancelled], true)
            || ($order->expires_at !== null && $order->expires_at->isPast())
        ) {
            throw ValidationException::withMessages([
                'order_code' => 'Order sudah tidak aktif atau kedaluwarsa dan tidak dapat dibayar.',
            ]);
        }
    }

    private function markOrderPaid(Order $order): void
    {
        $order->update(['status' => OrderStatus::Paid]);

        $registrations = $order->registrations()
            ->orderBy('category_id')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($registrations as $registration) {
            $registration->update([
                'status' => RegistrationStatus::Paid,
                'bib' => $registration->bib ?? $this->generateBib->handle($registration),
            ]);
        }
    }
}
