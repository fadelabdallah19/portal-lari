import { Head, Link } from '@inertiajs/react';
import {
    AlertCircle,
    CalendarDays,
    ClipboardCheck,
    Store,
    Ticket,
    Users,
    Wallet,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatEventDate, formatEventPrice } from '@/lib/events';
import {
    index as eoEventsIndex,
    show as eoEventShow,
} from '@/routes/eo/events';
import { apply as organizerApply } from '@/routes/organizer';
import type {
    EoAttentionEvent,
    EoDashboardEvent,
    EoDashboardStats,
} from '@/types';

type Props = {
    stats: EoDashboardStats;
    upcomingEvents: EoDashboardEvent[];
    attentionEvents: EoAttentionEvent[];
    organizerStatus: string | null;
    organizerReviewNote: string | null;
};

const statusLabels: Record<string, string> = {
    draft: 'Draft',
    submitted: 'Menunggu verifikasi',
    revision: 'Perlu revisi',
    published: 'Published',
    closed: 'Ditutup',
    finished: 'Selesai',
};

export default function EoDashboard({
    stats,
    upcomingEvents,
    attentionEvents,
    organizerStatus,
    organizerReviewNote,
}: Props) {
    return (
        <>
            <Head title="Dashboard EO" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Dashboard EO
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Pantau event, peserta, dan race pack yang kamu
                            kelola.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={eoEventsIndex()}>Kelola event</Link>
                    </Button>
                </div>

                {organizerStatus === 'revision' && (
                    <div className="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        <div className="flex items-start gap-3">
                            <AlertCircle className="mt-0.5 size-4 shrink-0" />
                            <div>
                                <p className="font-medium">
                                    Pengajuan organizer perlu diperbaiki
                                </p>
                                <p className="mt-1">
                                    {organizerReviewNote ??
                                        'Perbarui data atau dokumen pengajuan, lalu kirim ulang untuk direview admin.'}
                                </p>
                            </div>
                        </div>
                        <Button asChild size="sm" variant="outline">
                            <Link href={organizerApply()}>
                                Perbarui pengajuan
                            </Link>
                        </Button>
                    </div>
                )}

                {organizerStatus === 'pending' && (
                    <div className="flex items-start gap-3 rounded-lg border bg-muted/40 p-4 text-sm text-muted-foreground">
                        <AlertCircle className="mt-0.5 size-4 shrink-0" />
                        <p>
                            Pengajuan organizer sedang menunggu verifikasi
                            admin. Kamu bisa menyiapkan event setelah profil
                            disetujui.
                        </p>
                    </div>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        icon={<CalendarDays className="size-4" />}
                        label="Event"
                        value={stats.events}
                        hint={`${stats.publishedEvents} published · ${stats.submittedEvents + stats.revisionEvents} perlu review`}
                    />
                    <StatCard
                        icon={<Users className="size-4" />}
                        label="Peserta lunas"
                        value={stats.paidRegistrations}
                        hint={`${stats.pendingRegistrations} menunggu bayar`}
                    />
                    <StatCard
                        icon={<Ticket className="size-4" />}
                        label="Race pack diserahkan"
                        value={stats.handovers}
                        hint="Sudah diambil peserta"
                    />
                    <StatCard
                        icon={<Wallet className="size-4" />}
                        label="Pendapatan"
                        value={formatEventPrice(stats.revenue)}
                        hint="Dari peserta lunas"
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="flex-row items-start justify-between gap-3">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <CalendarDays className="size-5" />
                                    Event mendatang
                                </CardTitle>
                                <CardDescription>
                                    Event terdekat yang sedang kamu kelola.
                                </CardDescription>
                            </div>
                            <Button asChild variant="outline" size="sm">
                                <Link href={eoEventsIndex()}>Semua</Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {upcomingEvents.length === 0 ? (
                                <div className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                                    <p>Belum ada event mendatang.</p>
                                    <Button
                                        asChild
                                        variant="link"
                                        className="mt-1 h-auto p-0"
                                    >
                                        <Link href={eoEventsIndex()}>
                                            Buat event pertama
                                        </Link>
                                    </Button>
                                </div>
                            ) : (
                                upcomingEvents.map((event) => (
                                    <div
                                        key={event.id}
                                        className="rounded-md border p-3 text-sm"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <Link
                                                    href={eoEventShow(event.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {event.name}
                                                </Link>
                                                <p className="mt-1 text-muted-foreground">
                                                    {event.city} ·{' '}
                                                    {formatEventDate(
                                                        event.startAt,
                                                    )}
                                                </p>
                                            </div>
                                            <Badge variant="outline">
                                                {statusLabels[event.status] ??
                                                    event.status}
                                            </Badge>
                                        </div>
                                        <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                            <span>
                                                {event.paidRegistrations}{' '}
                                                peserta lunas
                                            </span>
                                            <span>
                                                {event.pendingRegistrations}{' '}
                                                menunggu bayar
                                            </span>
                                            <span>
                                                {event.handovers} race pack
                                            </span>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ClipboardCheck className="size-5" />
                                Perlu tindakan
                            </CardTitle>
                            <CardDescription>
                                Event yang menunggu review atau perlu revisi.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {attentionEvents.length === 0 ? (
                                <p className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                                    Tidak ada event yang perlu tindakan.
                                </p>
                            ) : (
                                attentionEvents.map((event) => (
                                    <div
                                        key={event.id}
                                        className="rounded-md border p-3 text-sm"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <Link
                                                    href={eoEventShow(event.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {event.name}
                                                </Link>
                                                <p className="mt-1 text-muted-foreground">
                                                    {event.city}
                                                </p>
                                            </div>
                                            <Badge variant="outline">
                                                {statusLabels[event.status] ??
                                                    event.status}
                                            </Badge>
                                        </div>
                                        {event.status === 'revision' &&
                                            event.reviewNote && (
                                                <p className="mt-3 rounded-md bg-amber-50 p-2 text-xs text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                                                    {event.reviewNote}
                                                </p>
                                            )}
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardContent className="flex flex-wrap items-center justify-between gap-3 pt-6 text-sm">
                        <div className="flex items-center gap-2 text-muted-foreground">
                            <Store className="size-4" />
                            Kelola kategori, kuota, peserta, dan race pack dari
                            panel penyelenggara.
                        </div>
                        <Button asChild size="sm">
                            <Link href={eoEventsIndex()}>Buka panel EO</Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function StatCard({
    icon,
    label,
    value,
    hint,
}: {
    icon: React.ReactNode;
    label: string;
    value: number | string;
    hint?: string;
}) {
    return (
        <Card>
            <CardContent className="pt-6">
                <p className="flex items-center gap-2 text-xs text-muted-foreground">
                    {icon}
                    {label}
                </p>
                <p className="mt-2 text-2xl font-bold">{value}</p>
                {hint && (
                    <p className="mt-1 text-xs text-muted-foreground">{hint}</p>
                )}
            </CardContent>
        </Card>
    );
}
