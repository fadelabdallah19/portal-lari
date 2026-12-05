import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarDays,
    Clock,
    MapPin,
    ShieldCheck,
    Store,
    Ticket,
    Wallet,
} from 'lucide-react';
import { useState } from 'react';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import { StatCard } from '@/components/stat-card';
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
} from '@/lib/events';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as eoEventsIndex } from '@/routes/eo/events';
import { index as eventsIndex, show as eventShow } from '@/routes/events';
import { payment as orderPayment } from '@/routes/orders';
import { apply as organizerApply } from '@/routes/organizer';
import { index as ticketsIndex, show as ticketShow } from '@/routes/tickets';
import type {
    Auth,
    DashboardInvitation,
    DashboardRecommendedEvent,
    DashboardStats,
    PendingOrder,
    TicketSummary,
} from '@/types';

type Props = {
    pendingInvitations?: DashboardInvitation[];
    stats: DashboardStats;
    pendingOrders: PendingOrder[];
    upcomingTickets: TicketSummary[];
    recommendedEvents: DashboardRecommendedEvent[];
};

const organizerStatusLabels: Record<string, string> = {
    pending: 'Menunggu verifikasi',
    verified: 'Terverifikasi',
    revision: 'Perlu revisi',
    rejected: 'Ditolak',
};

export default function Dashboard({
    pendingInvitations = [],
    stats,
    pendingOrders,
    upcomingTickets,
    recommendedEvents,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const [showInvitations, setShowInvitations] = useState(
        pendingInvitations.length > 0,
    );

    return (
        <>
            <Head title="Dashboard" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <div className="relative overflow-hidden rounded-3xl border border-sidebar-border/40 bg-sidebar p-6 text-sidebar-foreground shadow-xl shadow-sidebar/20 sm:p-8">
                    <div className="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full bg-primary/25 blur-3xl" />
                    <div className="pointer-events-none absolute -bottom-32 left-1/3 size-72 rounded-full bg-chart-2/20 blur-3xl" />
                    <div className="relative flex flex-wrap items-start justify-between gap-6">
                        <div className="max-w-2xl">
                            <p className="text-xs font-bold tracking-[0.22em] text-sidebar-foreground/50 uppercase">
                                Dashboard pelari
                            </p>
                            <h1 className="mt-2 text-3xl font-extrabold tracking-tight text-balance sm:text-4xl">
                                Selamat datang, {auth.user.name}
                            </h1>
                            <p className="mt-2 text-sm text-sidebar-foreground/70">
                                Pantau tiket, pembayaran, dan event berikutnya
                                dalam satu tempat.
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button
                                asChild
                                className="bg-white text-slate-950 shadow-lg shadow-black/10 hover:bg-white/90"
                            >
                                <Link href={eventsIndex()}>
                                    Cari event
                                    <ArrowRight />
                                </Link>
                            </Button>
                            <Button
                                asChild
                                variant="outline"
                                className="border-white/20 bg-white/5 text-white hover:bg-white/10 hover:text-white"
                            >
                                <Link href={ticketsIndex()}>Tiket saya</Link>
                            </Button>
                            {auth.user.role === 'runner' && (
                                <Button
                                    asChild
                                    variant="outline"
                                    className="border-white/20 bg-white/5 text-white hover:bg-white/10 hover:text-white"
                                >
                                    <Link href={organizerApply()}>Jadi EO</Link>
                                </Button>
                            )}
                            {auth.user.role === 'organizer' && (
                                <Button
                                    asChild
                                    variant="outline"
                                    className="border-white/20 bg-white/5 text-white hover:bg-white/10 hover:text-white"
                                >
                                    <Link href={eoEventsIndex()}>
                                        <Store />
                                        Panel EO
                                    </Link>
                                </Button>
                            )}
                            {auth.user.role === 'admin' && (
                                <Button
                                    asChild
                                    variant="outline"
                                    className="border-white/20 bg-white/5 text-white hover:bg-white/10 hover:text-white"
                                >
                                    <Link href={adminDashboard()}>
                                        <ShieldCheck />
                                        Admin
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        icon={<Ticket />}
                        label="Tiket aktif"
                        value={stats.paidTickets}
                        hint={`${stats.upcomingTickets} event mendatang`}
                        tone="primary"
                    />
                    <StatCard
                        icon={<CalendarDays />}
                        label="Event mendatang"
                        value={stats.upcomingTickets}
                        hint="Dari tiket yang sudah lunas"
                        tone="teal"
                    />
                    <StatCard
                        icon={<Wallet />}
                        label="Menunggu bayar"
                        value={stats.pendingOrders}
                        hint="Kuota ditahan sementara"
                        tone="amber"
                    />
                    <StatCard
                        icon={<Store />}
                        label="Status organizer"
                        value={
                            stats.organizerStatus
                                ? (organizerStatusLabels[
                                      stats.organizerStatus
                                  ] ?? stats.organizerStatus)
                                : 'Belum terdaftar'
                        }
                        hint={
                            stats.organizerStatus
                                ? 'Profil penyelenggara'
                                : 'Ajukan lewat menu Jadi EO'
                        }
                        tone="violet"
                    />
                </div>

                {pendingOrders.length > 0 && (
                    <Card>
                        <CardHeader className="flex-row items-start justify-between gap-3">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <Wallet className="size-5" />
                                    Menunggu pembayaran
                                </CardTitle>
                                <CardDescription>
                                    Selesaikan sebelum kuota dilepas kembali.
                                </CardDescription>
                            </div>
                            <Button asChild size="sm" variant="outline">
                                <Link href={ticketsIndex()}>Semua</Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {pendingOrders.map((order) => (
                                <div
                                    key={order.id}
                                    className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border/70 bg-muted/20 p-3 text-sm"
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

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="flex-row items-start justify-between gap-3">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <Ticket className="size-5" />
                                    Event mendatang
                                </CardTitle>
                                <CardDescription>
                                    Tiket yang sudah aktif untuk kamu.
                                </CardDescription>
                            </div>
                            <Button asChild size="sm" variant="outline">
                                <Link href={ticketsIndex()}>Semua</Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {upcomingTickets.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada tiket untuk event mendatang.
                                </p>
                            ) : (
                                upcomingTickets.map((ticket) => (
                                    <div
                                        key={ticket.id}
                                        className="rounded-xl border border-border/70 bg-muted/20 p-3 text-sm"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div>
                                                <p className="font-medium">
                                                    {ticket.event}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    {ticket.category}
                                                    {ticket.bib
                                                        ? ` · ${ticket.bib}`
                                                        : ''}
                                                </p>
                                            </div>
                                            <Badge variant="outline">
                                                {formatEventDate(
                                                    ticket.startAt,
                                                )}
                                            </Badge>
                                        </div>
                                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                                            <span className="flex items-center gap-1.5 text-muted-foreground">
                                                <MapPin className="size-3.5" />
                                                {ticket.venue}
                                            </span>
                                            <Button asChild size="sm">
                                                <Link
                                                    href={ticketShow(ticket.id)}
                                                >
                                                    Lihat tiket
                                                </Link>
                                            </Button>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <CalendarDays className="size-5" />
                                Rekomendasi event
                            </CardTitle>
                            <CardDescription>
                                Event terdekat dari penyelenggara terverifikasi.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {recommendedEvents.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada event yang dibuka.
                                </p>
                            ) : (
                                recommendedEvents.map((event) => (
                                    <Link
                                        key={event.id}
                                        href={eventShow(event.slug)}
                                        className="block rounded-xl border border-border/70 bg-muted/20 p-3 text-sm transition-colors hover:border-primary/30 hover:bg-accent/50"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div>
                                                <p className="font-medium">
                                                    {event.name}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    {event.organizer} ·{' '}
                                                    {event.city}
                                                </p>
                                            </div>
                                            <Badge variant="outline">
                                                {formatEventDate(event.startAt)}
                                            </Badge>
                                        </div>
                                        <span className="mt-2 flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <Clock className="size-3.5" />
                                            Lihat detail dan daftar
                                        </span>
                                    </Link>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: props.currentTeam ? dashboard(props.currentTeam.slug) : '/',
        },
    ],
});
