import { Head, Link, router, usePage } from '@inertiajs/react';
import { CheckCircle2, Clock, CreditCard, ExternalLink } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatEventDateTime, formatEventPrice } from '@/lib/events';
import { cancel as cancelOrder } from '@/routes/orders';
import { index as ticketsIndex } from '@/routes/tickets';
import {
    midtrans as startMidtransPayment,
    simulate,
} from '@/routes/orders/payment';
import type { PaymentOrder } from '@/types';

type Props = {
    order: PaymentOrder;
    sandbox: boolean;
    midtrans: {
        enabled: boolean;
        sandbox: boolean;
    };
};

const statusLabels: Record<string, string> = {
    pending: 'Menunggu pembayaran',
    paid: 'Dibayar',
    expired: 'Kedaluwarsa',
    cancelled: 'Dibatalkan',
};

export default function OrderPayment({ order, sandbox, midtrans }: Props) {
    const [processing, setProcessing] = useState(false);
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    function payWithMidtrans() {
        setProcessing(true);
        router.post(
            startMidtransPayment.url(order.id),
            {},
            {
                onFinish: () => setProcessing(false),
            },
        );
    }

    function simulatePayment() {
        setProcessing(true);
        router.post(
            simulate.url(order.id),
            {},
            {
                onFinish: () => setProcessing(false),
            },
        );
    }

    function cancelPayment() {
        if (
            !window.confirm(
                'Batalkan order ini? Kuota dan kode promo akan dilepas.',
            )
        ) {
            return;
        }

        setProcessing(true);
        router.post(
            cancelOrder.url(order.id),
            {},
            {
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <>
            <Head title={`Pembayaran ${order.code}`} />

            <div className="mx-auto w-full max-w-4xl space-y-6 p-4 sm:p-6">
                <div>
                    <p className="text-sm text-muted-foreground">
                        Order {order.code}
                    </p>
                    <h1 className="mt-1 text-2xl font-bold tracking-tight">
                        Pembayaran pendaftaran
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {order.event.name ?? 'Event'} ·{' '}
                        {order.registrations.length} peserta
                    </p>
                </div>

                <Card>
                    <CardHeader className="flex-row items-start justify-between gap-4">
                        <div>
                            <CardTitle>Total pembayaran</CardTitle>
                            <CardDescription>
                                Selesaikan sebelum batas waktu agar kuota tidak
                                dilepas.
                            </CardDescription>
                        </div>
                        <Badge
                            variant={
                                order.status === 'paid' ? 'default' : 'outline'
                            }
                        >
                            {statusLabels[order.status] ?? order.status}
                        </Badge>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <p className="text-3xl font-bold">
                            {formatEventPrice(order.total)}
                        </p>
                        {order.expiresAt && order.status === 'pending' && (
                            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                <Clock className="size-4" />
                                Bayar sebelum{' '}
                                {formatEventDateTime(order.expiresAt)}
                            </p>
                        )}

                        <div className="space-y-2 rounded-lg border p-4 text-sm">
                            <div className="flex justify-between gap-3">
                                <span className="text-muted-foreground">
                                    Subtotal
                                </span>
                                <span>{formatEventPrice(order.subtotal)}</span>
                            </div>
                            {order.discount > 0 && (
                                <div className="flex justify-between gap-3">
                                    <span className="text-muted-foreground">
                                        Diskon
                                    </span>
                                    <span className="text-emerald-600">
                                        -{formatEventPrice(order.discount)}
                                    </span>
                                </div>
                            )}
                            {order.fee > 0 && (
                                <div className="flex justify-between gap-3">
                                    <span className="text-muted-foreground">
                                        Biaya layanan
                                    </span>
                                    <span>{formatEventPrice(order.fee)}</span>
                                </div>
                            )}
                            <div className="flex justify-between gap-3 border-t pt-2 font-semibold">
                                <span>Total</span>
                                <span>{formatEventPrice(order.total)}</span>
                            </div>
                        </div>

                        {errors.payment && (
                            <p
                                role="alert"
                                className="rounded-md border border-destructive/40 p-3 text-sm text-destructive"
                            >
                                {errors.payment}
                            </p>
                        )}

                        {order.status === 'paid' ? (
                            <div className="space-y-3">
                                <p className="flex items-center gap-2 text-sm text-emerald-600">
                                    <CheckCircle2 className="size-4" />
                                    Pembayaran berhasil. E-ticket sudah
                                    tersedia.
                                </p>
                                <Button asChild>
                                    <Link href={ticketsIndex()}>
                                        <ExternalLink />
                                        Lihat tiket saya
                                    </Link>
                                </Button>
                            </div>
                        ) : order.status === 'pending' ? (
                            <div className="space-y-3">
                                {midtrans.enabled ? (
                                    <>
                                        <div className="rounded-lg border bg-muted/30 p-4 text-sm">
                                            <p className="flex items-center gap-2 font-medium">
                                                <CreditCard className="size-4" />
                                                QRIS / Virtual Account
                                            </p>
                                            <p className="mt-2 text-muted-foreground">
                                                Anda akan diarahkan ke halaman
                                                Midtrans
                                                {midtrans.sandbox
                                                    ? ' Sandbox'
                                                    : ''}{' '}
                                                untuk memilih pembayaran QRIS
                                                atau Virtual Account.
                                                {midtrans.sandbox &&
                                                    ' Mode simulasi: tidak ada dana sungguhan yang ditagih.'}
                                            </p>
                                        </div>
                                        <Button
                                            onClick={payWithMidtrans}
                                            disabled={processing}
                                            className="w-full sm:w-auto"
                                        >
                                            <CreditCard />
                                            {processing
                                                ? 'Memproses...'
                                                : midtrans.sandbox
                                                  ? 'Bayar QRIS / VA (Midtrans Sandbox)'
                                                  : 'Bayar QRIS / VA'}
                                        </Button>
                                    </>
                                ) : (
                                    <div className="rounded-lg border bg-muted/30 p-4 text-sm">
                                        <p className="flex items-center gap-2 font-medium">
                                            <CreditCard className="size-4" />
                                            Instruksi pembayaran
                                        </p>
                                        <p className="mt-2 text-muted-foreground">
                                            Transfer ke virtual account{' '}
                                            <span className="font-mono font-medium text-foreground">
                                                8808{' '}
                                                {order.code.replace('ORD-', '')}
                                            </span>{' '}
                                            sebesar{' '}
                                            {formatEventPrice(order.total)}.
                                        </p>
                                    </div>
                                )}
                                {sandbox && !midtrans.enabled && (
                                    <Button
                                        onClick={simulatePayment}
                                        disabled={processing}
                                        className="w-full sm:w-auto"
                                    >
                                        <CreditCard />
                                        {processing
                                            ? 'Memproses...'
                                            : 'Simulasikan pembayaran sandbox'}
                                    </Button>
                                )}
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={cancelPayment}
                                    disabled={processing}
                                    className="w-full text-destructive hover:text-destructive sm:w-auto"
                                >
                                    Batalkan order
                                </Button>
                            </div>
                        ) : (
                            <p className="text-sm text-destructive">
                                Order ini sudah tidak aktif. Silakan buat
                                pendaftaran baru.
                            </p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Peserta</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {order.registrations.map((registration) => (
                            <div
                                key={registration.id}
                                className="flex flex-wrap items-center justify-between gap-2 border-b pb-2 last:border-0 last:pb-0"
                            >
                                <div>
                                    <p className="font-medium">
                                        {registration.name}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {registration.category}
                                        {registration.bib
                                            ? ` · BIB ${registration.bib}`
                                            : ''}
                                    </p>
                                </div>
                                <span>
                                    {formatEventPrice(registration.price)}
                                </span>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                {order.payments.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Riwayat pembayaran</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {order.payments.map((payment) => (
                                <div
                                    key={payment.gatewayRef}
                                    className="flex flex-wrap items-center justify-between gap-2 border-b pb-2 last:border-0 last:pb-0"
                                >
                                    <div>
                                        <p className="font-mono text-xs">
                                            {payment.gatewayRef}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {payment.method ?? 'Gateway'} ·{' '}
                                            {payment.status}
                                        </p>
                                    </div>
                                    <span>
                                        {formatEventPrice(payment.amount)}
                                    </span>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}
