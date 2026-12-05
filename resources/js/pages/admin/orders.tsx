import { Head, Link, router } from '@inertiajs/react';
import { ReceiptText, RotateCcw, Search, XCircle } from 'lucide-react';
import type { FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    formatEventDateTime,
    formatEventPrice,
    paginationLabel,
} from '@/lib/events';
import {
    cancel as cancelOrder,
    index as ordersIndex,
    refund as refundOrder,
} from '@/routes/admin/orders';
import type { AdminOrder, Paginated } from '@/types';

type Props = {
    orders: Paginated<AdminOrder>;
    filters: {
        status: string;
        search: string;
    };
    statuses: string[];
};

const statusLabels: Record<string, string> = {
    pending: 'Menunggu pembayaran',
    paid: 'Dibayar',
    expired: 'Kedaluwarsa',
    cancelled: 'Dibatalkan',
};

export default function AdminOrders({ orders, filters, statuses }: Props) {
    function search(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const form = new FormData(event.currentTarget);
        const search = form.get('search');
        const searchValue = typeof search === 'string' ? search : '';

        router.get(
            ordersIndex.url(),
            {
                ...(searchValue === '' ? {} : { search: searchValue }),
                ...(filters.status === '' ? {} : { status: filters.status }),
            },
            { preserveState: true, replace: true },
        );
    }

    function filterStatus(status: string) {
        router.get(
            ordersIndex.url(),
            {
                ...(filters.search === '' ? {} : { search: filters.search }),
                ...(status === '' ? {} : { status }),
            },
            { preserveState: true, replace: true },
        );
    }

    function cancel(order: AdminOrder) {
        if (
            !window.confirm(
                `Batalkan order ${order.code}? Kuota dan kode promo akan dilepas.`,
            )
        ) {
            return;
        }

        router.post(cancelOrder.url(order.id), {}, { preserveScroll: true });
    }

    function refund(order: AdminOrder) {
        if (
            !window.confirm(
                `Tandai order ${order.code} sebagai refund manual? Status pembayaran dan pendaftaran akan dibatalkan.`,
            )
        ) {
            return;
        }

        router.post(refundOrder.url(order.id), {}, { preserveScroll: true });
    }

    return (
        <>
            <Head title="Pesanan" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Pesanan
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Pantau pembayaran, batalkan order pending, atau catat
                        refund manual.
                    </p>
                </div>

                <form onSubmit={search} className="flex flex-wrap gap-2">
                    <div className="relative min-w-56 flex-1">
                        <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                        <Input
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Cari kode order, pengguna, atau event..."
                            className="pl-9"
                        />
                    </div>
                    <select
                        aria-label="Filter status order"
                        value={filters.status}
                        onChange={(event) => filterStatus(event.target.value)}
                        className="select-input w-full sm:w-auto"
                    >
                        <option value="">Semua status</option>
                        {statuses.map((status) => (
                            <option key={status} value={status}>
                                {statusLabels[status] ?? status}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                </form>

                {orders.data.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-muted-foreground">
                            Tidak ada pesanan yang cocok.
                        </CardContent>
                    </Card>
                ) : (
                    <div className="space-y-3">
                        {orders.data.map((order) => (
                            <Card key={order.id}>
                                <CardHeader className="gap-2">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <CardTitle className="flex items-center gap-2 text-base">
                                                <ReceiptText className="size-4" />
                                                {order.code}
                                            </CardTitle>
                                            <CardDescription>
                                                {order.user ?? 'Pengguna'}
                                                {order.email
                                                    ? ` · ${order.email}`
                                                    : ''}
                                            </CardDescription>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge variant="outline">
                                                {statusLabels[order.status] ??
                                                    order.status}
                                            </Badge>
                                            <span className="font-semibold">
                                                {formatEventPrice(order.total)}
                                            </span>
                                        </div>
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-3 text-sm">
                                    <div className="flex flex-wrap gap-x-5 gap-y-1 text-muted-foreground">
                                        <span>
                                            {order.event ??
                                                'Event tidak diketahui'}
                                        </span>
                                        <span>
                                            {order.participants} peserta
                                        </span>
                                        {order.paidAt && (
                                            <span>
                                                Dibayar{' '}
                                                {formatEventDateTime(
                                                    order.paidAt,
                                                )}
                                            </span>
                                        )}
                                        {order.createdAt && (
                                            <span>
                                                Dibuat{' '}
                                                {formatEventDateTime(
                                                    order.createdAt,
                                                )}
                                            </span>
                                        )}
                                    </div>

                                    {order.status === 'pending' && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => cancel(order)}
                                        >
                                            <XCircle />
                                            Batalkan order
                                        </Button>
                                    )}
                                    {order.status === 'paid' && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => refund(order)}
                                        >
                                            <RotateCcw />
                                            Tandai refund manual
                                        </Button>
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                <Pagination links={orders.links} total={orders.total} />
            </div>
        </>
    );
}

function Pagination({
    links,
    total,
}: {
    links: Paginated<AdminOrder>['links'];
    total: number;
}) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p className="text-muted-foreground">{total} pesanan</p>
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
