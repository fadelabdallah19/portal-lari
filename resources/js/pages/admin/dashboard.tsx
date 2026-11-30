import { Head, Link } from '@inertiajs/react';
import {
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
import { index as organizersIndex } from '@/routes/admin/organizers';
import { index as eventsIndex } from '@/routes/admin/events';
import { index as masterDataIndex } from '@/routes/admin/master-data';
import type { AdminStats } from '@/types';

type Props = {
    stats: AdminStats;
    pendingOrganizers: Array<{
        id: number;
        name: string;
        user: string;
        email: string;
        createdAt: string | null;
    }>;
    pendingEvents: Array<{
        id: number;
        name: string;
        organizer: string;
        city: string;
        startAt: string;
    }>;
};

export default function AdminDashboard({
    stats,
    pendingOrganizers,
    pendingEvents,
}: Props) {
    return (
        <>
            <Head title="Admin" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Admin portal
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Verifikasi penyelenggara dan event, pantau
                            pendaftaran serta pendapatan.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={masterDataIndex()}>Kelola master data</Link>
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        icon={<Store className="size-4" />}
                        label="Penyelenggara"
                        value={stats.organizers}
                        hint={`${stats.pendingOrganizers} menunggu verifikasi`}
                    />
                    <StatCard
                        icon={<CalendarDays className="size-4" />}
                        label="Event aktif"
                        value={stats.activeEvents}
                        hint={`${stats.events} total · ${stats.pendingEvents} menunggu review`}
                    />
                    <StatCard
                        icon={<Users className="size-4" />}
                        label="Peserta lunas"
                        value={stats.paidRegistrations}
                        hint={`${stats.paidOrders} order dibayar`}
                    />
                    <StatCard
                        icon={<Wallet className="size-4" />}
                        label="Pendapatan"
                        value={formatEventPrice(stats.revenue)}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="flex-row items-start justify-between gap-3">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <ClipboardCheck className="size-5" />
                                    Penyelenggara menunggu
                                </CardTitle>
                                <CardDescription>
                                    Tinjau profil sebelum memberi akses event.
                                </CardDescription>
                            </div>
                            <Button asChild variant="outline" size="sm">
                                <Link href={organizersIndex()}>Semua</Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {pendingOrganizers.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Tidak ada antrean verifikasi.
                                </p>
                            ) : (
                                pendingOrganizers.map((organizer) => (
                                    <div
                                        key={organizer.id}
                                        className="flex items-center justify-between gap-3 rounded-md border p-3 text-sm"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {organizer.name}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {organizer.user} ·{' '}
                                                {organizer.email}
                                            </p>
                                        </div>
                                        <Badge variant="outline">Pending</Badge>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex-row items-start justify-between gap-3">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <Ticket className="size-5" />
                                    Event menunggu review
                                </CardTitle>
                                <CardDescription>
                                    Event yang sudah diajukan penyelenggara.
                                </CardDescription>
                            </div>
                            <Button asChild variant="outline" size="sm">
                                <Link href={eventsIndex()}>Semua</Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {pendingEvents.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Tidak ada event menunggu review.
                                </p>
                            ) : (
                                pendingEvents.map((event) => (
                                    <div
                                        key={event.id}
                                        className="flex items-center justify-between gap-3 rounded-md border p-3 text-sm"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {event.name}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {event.organizer} · {event.city}{' '}
                                                ·{' '}
                                                {formatEventDate(event.startAt)}
                                            </p>
                                        </div>
                                        <Badge variant="outline">
                                            Submitted
                                        </Badge>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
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
