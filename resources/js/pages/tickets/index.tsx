import { Head, Link } from '@inertiajs/react';
import { CalendarDays, Clock, Ticket, Wallet } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    formatEventDate,
    formatEventDateTime,
    formatEventPrice,
    paginationLabel,
} from '@/lib/events';
import { payment as orderPayment } from '@/routes/orders';
import { show as eventShow } from '@/routes/events';
import { show as ticketShow } from '@/routes/tickets';
import type {
    Paginated,
    PendingOrder,
    TicketSummary,
} from '@/types';

type Props = {
    registrations: Paginated<TicketSummary>;
    pendingOrders: PendingOrder[];
};

const statusLabels: Record<string, string> = {
    pending: 'Menunggu pembayaran',
    paid: 'Aktif',
    expired: 'Kedaluwarsa',
    cancelled: 'Dibatalkan',
};

export default function TicketsIndex({
    registrations,
    pendingOrders,
}: Props) {
    return (
        <>
            <Head title="Tiket Saya" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 sm:p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Tiket Saya
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        E-ticket, BIB, dan QR pengambilan race pack.
                    </p>
                </div>

                {pendingOrders.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Wallet className="size-5" />
                                Menunggu pembayaran
                            </CardTitle>
                            <CardDescription>
                                Kuota ditahan sampai batas waktu pembayaran.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {pendingOrders.map((order) => (
                                <div
                                    key={order.id}
                                    className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3 text-sm"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {order.event ?? 'Event'}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {order.code} ·{' '}
                                            {formatEventPrice(order.total)}
                                            {order.expiresAt
                                                ? ` · sebelum ${formatEventDateTime(order.expiresAt)}`
                                                : ''}
                                        </p>
                                    </div>
                                    <Button asChild size="sm">
                                        <Link href={orderPayment(order.id)}>
                                            Bayar
                                        </Link>
                                    </Button>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}

                {registrations.data.length === 0 ? (
                    <Card>
                        <CardContent className="flex flex-col items-center gap-3 py-14 text-center">
                            <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                                <Ticket className="size-5 text-muted-foreground" />
                            </div>
                            <div>
                                <p className="font-medium">
                                    Belum ada tiket
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Tiket muncul setelah pembayaran berhasil.
                                </p>
                            </div>
                            <Button asChild variant="outline">
                                <Link href="/events">Cari event</Link>
                            </Button>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2">
                        {registrations.data.map((registration) => (
                            <Card key={registration.id}>
                                <CardHeader className="gap-2">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <CardTitle className="text-base">
                                                {registration.event}
                                            </CardTitle>
                                            <CardDescription>
                                                {registration.category}
                                            </CardDescription>
                                        </div>
                                        <Badge
                                            variant={
                                                registration.status === 'paid'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                        >
                                            {statusLabels[
                                                registration.status
                                            ] ?? registration.status}
                                        </Badge>
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-3 text-sm">
                                    <p className="flex items-center gap-2 text-muted-foreground">
                                        <CalendarDays className="size-4" />
                                        {formatEventDate(registration.startAt)}
                                    </p>
                                    {registration.rpcLocation && (
                                        <p className="flex items-center gap-2 text-muted-foreground">
                                            <Clock className="size-4" />
                                            RPC {registration.rpcLocation}
                                        </p>
                                    )}
                                    <div className="flex items-center justify-between gap-3">
                                        <span className="font-mono text-lg font-semibold">
                                            {registration.bib ?? 'BIB belum terbit'}
                                        </span>
                                        <Button asChild size="sm">
                                            <Link
                                                href={ticketShow(
                                                    registration.id,
                                                )}
                                            >
                                                Lihat tiket
                                            </Link>
                                        </Button>
                                    </div>
                                    <Link
                                        href={eventShow(
                                            registration.eventSlug,
                                        )}
                                        className="text-xs text-muted-foreground underline-offset-4 hover:underline"
                                    >
                                        Lihat detail event
                                    </Link>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                <Pagination
                    links={registrations.links}
                    label={`${registrations.total} tiket`}
                />
            </div>
        </>
    );
}

function Pagination({
    links,
    label,
}: {
    links: Paginated<TicketSummary>['links'];
    label: string;
}) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p className="text-muted-foreground">{label}</p>
            <div className="flex flex-wrap gap-1">
                {links.map((link, index) =>
                    link.url ? (
                        <Link
                            key={`${link.label}-${index}`}
                            href={link.url}
                            className={
                                link.active
                                    ? 'rounded-md bg-primary px-3 py-1.5 text-primary-foreground'
                                    : 'rounded-md border px-3 py-1.5 hover:bg-muted'
                            }
                        >
                            {paginationLabel(link.label)}
                        </Link>
                    ) : (
                        <span
                            key={`${link.label}-${index}`}
                            className="rounded-md border px-3 py-1.5 text-muted-foreground opacity-50"
                        >
                            {paginationLabel(link.label)}
                        </span>
                    ),
                )}
            </div>
        </div>
    );
}
