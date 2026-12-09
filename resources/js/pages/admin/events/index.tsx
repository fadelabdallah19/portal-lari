import { Head, Link, router, useForm } from '@inertiajs/react';
import { Ban, Filter } from 'lucide-react';
import { useState } from 'react';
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
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { formatEventDate, paginationLabel } from '@/lib/events';
import { cancel, index, update } from '@/routes/admin/events';
import type { AdminEvent, Paginated } from '@/types';

type Props = {
    events: Paginated<AdminEvent>;
    filters: {
        status: string;
    };
    statuses: string[];
};

const statusLabels: Record<string, string> = {
    draft: 'Draft',
    submitted: 'Menunggu review',
    revision: 'Perlu revisi',
    published: 'Tayang',
    closed: 'Ditutup',
    finished: 'Selesai',
    cancelled: 'Dibatalkan',
};

export default function AdminEvents({ events, filters, statuses }: Props) {
    const reviewStatuses = statuses.filter((status) => status !== 'cancelled');

    function changeStatus(event: AdminEvent, status: string) {
        const reviewNote =
            status === 'revision'
                ? (window.prompt('Catatan revisi untuk penyelenggara:') ?? '')
                : '';

        router.patch(
            update.url(event.id),
            { status, review_note: reviewNote },
            { preserveScroll: true },
        );
    }

    function filterStatus(status: string) {
        router.get(
            index.url({
                query: status === '' ? {} : { status },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Event" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Review event
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Publikasikan event yang sudah memenuhi syarat. Event
                        tayang dan organizer terverifikasi tampil di direktori.
                    </p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Filter className="size-5" />
                            Filter status
                        </CardTitle>
                        <CardDescription>
                            {events.total} event ditemukan.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <select
                            value={filters.status}
                            onChange={(e) => filterStatus(e.target.value)}
                            className="select-input w-full max-w-xs"
                        >
                            <option value="">Semua status</option>
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {statusLabels[status] ?? status}
                                </option>
                            ))}
                        </select>
                    </CardContent>
                </Card>

                <div className="space-y-3">
                    {events.data.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-muted-foreground">
                                Tidak ada event untuk filter ini.
                            </CardContent>
                        </Card>
                    ) : (
                        events.data.map((event) => (
                            <Card key={event.id}>
                                <CardHeader className="gap-2">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <CardTitle className="text-base">
                                                {event.name}
                                            </CardTitle>
                                            <CardDescription>
                                                {event.organizer} · {event.city}{' '}
                                                ·{' '}
                                                {formatEventDate(event.startAt)}
                                            </CardDescription>
                                        </div>
                                        <Badge
                                            variant={
                                                event.status === 'cancelled'
                                                    ? 'destructive'
                                                    : 'outline'
                                            }
                                        >
                                            {statusLabels[event.status] ??
                                                event.status}
                                        </Badge>
                                    </div>
                                </CardHeader>
                                <CardContent>
                                    <div className="mb-4 flex flex-wrap gap-3 text-sm">
                                        {(
                                            [
                                                ['gpx', 'File GPX'],
                                                ['permit', 'Izin keramaian'],
                                                [
                                                    'medicalPlan',
                                                    'Rencana medis',
                                                ],
                                            ] as const
                                        ).map(([key, label]) =>
                                            event.documents[key] ? (
                                                <a
                                                    key={key}
                                                    href={
                                                        event.documents[key] ??
                                                        undefined
                                                    }
                                                    className="text-primary underline-offset-4 hover:underline"
                                                >
                                                    {label}
                                                </a>
                                            ) : (
                                                <span
                                                    key={key}
                                                    className="text-muted-foreground"
                                                >
                                                    {label} belum ada
                                                </span>
                                            ),
                                        )}
                                    </div>

                                    {event.status === 'cancelled' &&
                                        event.cancellationReason && (
                                            <div className="mb-4 rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm dark:border-destructive/40 dark:bg-destructive/10">
                                                <p className="font-medium">
                                                    Alasan pembatalan
                                                </p>
                                                <p className="mt-1 text-muted-foreground">
                                                    {event.cancellationReason}
                                                </p>
                                            </div>
                                        )}

                                    <div className="flex flex-wrap items-center gap-2">
                                        {event.status === 'cancelled' ? (
                                            <span className="text-xs text-muted-foreground">
                                                {event.cancelledAt
                                                    ? `Dibatalkan ${formatEventDate(event.cancelledAt)}`
                                                    : 'Event dibatalkan'}
                                            </span>
                                        ) : (
                                            <>
                                                <select
                                                    value={event.status}
                                                    onChange={(e) =>
                                                        changeStatus(
                                                            event,
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="select-input w-auto"
                                                >
                                                    {reviewStatuses.map(
                                                        (status) => (
                                                            <option
                                                                key={status}
                                                                value={status}
                                                            >
                                                                {statusLabels[
                                                                    status
                                                                ] ?? status}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                                <span className="text-xs text-muted-foreground">
                                                    {event.publishedAt
                                                        ? `Dipublikasikan ${formatEventDate(event.publishedAt)}`
                                                        : 'Belum dipublikasikan'}
                                                </span>
                                                <CancelEventDialog
                                                    event={event}
                                                />
                                            </>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>

                <Pagination links={events.links} total={events.total} />
            </div>
        </>
    );
}

function CancelEventDialog({ event }: { event: AdminEvent }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ reason: '' });

    function submit(submitEvent: FormEvent<HTMLFormElement>) {
        submitEvent.preventDefault();

        form.patch(cancel.url(event.id), {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="destructive" size="sm">
                    <Ban />
                    Batalkan event
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Batalkan {event.name}?</DialogTitle>
                        <DialogDescription>
                            Event akan disembunyikan dari publik dan pendaftaran
                            ditutup. Order yang masih menunggu pembayaran akan
                            dibatalkan. Order yang sudah dibayar harus direfund
                            manual oleh EO.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor={`cancel-reason-${event.id}`}>
                            Alasan pembatalan
                        </Label>
                        <textarea
                            id={`cancel-reason-${event.id}`}
                            value={form.data.reason}
                            onChange={(e) =>
                                form.setData('reason', e.target.value)
                            }
                            rows={4}
                            required
                            maxLength={2000}
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                            placeholder="Contoh: Izin keramaian dicabut oleh pihak berwenang."
                        />
                        {form.errors.reason && (
                            <p className="text-sm text-destructive">
                                {form.errors.reason}
                            </p>
                        )}
                    </div>

                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="outline">
                                Tutup
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={form.processing}
                        >
                            Ya, batalkan event
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function Pagination({
    links,
    total,
}: {
    links: Paginated<AdminEvent>['links'];
    total: number;
}) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p className="text-muted-foreground">{total} event</p>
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
