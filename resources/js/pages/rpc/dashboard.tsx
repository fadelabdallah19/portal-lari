import { Head, Link } from '@inertiajs/react';
import {
    CalendarDays,
    CheckCircle2,
    Clock,
    MapPin,
    ScanLine,
    Ticket,
    Users,
} from 'lucide-react';
import { PageHeader } from '@/components/page-header';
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
import { formatEventDateTime } from '@/lib/events';
import { index as rpcIndex } from '@/routes/rpc';
import type {
    RpcDashboardEvent,
    RpcDashboardStats,
    RpcRecentHandover,
} from '@/types';

type Props = {
    stats: RpcDashboardStats;
    events: RpcDashboardEvent[];
    recentHandovers: RpcRecentHandover[];
};

export default function RpcDashboard({
    stats,
    events,
    recentHandovers,
}: Props) {
    return (
        <>
            <Head title="Dashboard RPC" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Petugas race pack"
                    title="Dashboard RPC"
                    description="Pantau event yang ditugaskan dan serah terima race pack."
                    actions={
                        <Button asChild>
                            <Link href={rpcIndex()}>
                                <ScanLine />
                                Scan RPC
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        icon={<CalendarDays />}
                        label="Event ditugaskan"
                        value={stats.events}
                        tone="primary"
                    />
                    <StatCard
                        icon={<Users />}
                        label="Peserta lunas"
                        value={stats.paidRegistrations}
                        tone="teal"
                    />
                    <StatCard
                        icon={<CheckCircle2 />}
                        label="Race pack diserahkan"
                        value={stats.handovers}
                        tone="amber"
                    />
                    <StatCard
                        icon={<Ticket />}
                        label="Sisa race pack"
                        value={stats.remaining}
                        tone="violet"
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <CalendarDays className="size-5" />
                                Event yang ditugaskan
                            </CardTitle>
                            <CardDescription>
                                Event tempat kamu bisa memproses serah terima
                                race pack.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {events.length === 0 ? (
                                <p className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                                    Belum ada event yang ditugaskan. Hubungi
                                    organizer untuk mendapatkan akses.
                                </p>
                            ) : (
                                events.map((event) => (
                                    <div
                                        key={event.id}
                                        className="rounded-md border p-3 text-sm"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <p className="font-medium">
                                                    {event.name}
                                                </p>
                                                <p className="mt-1 flex items-center gap-1 text-muted-foreground">
                                                    <MapPin className="size-3.5" />
                                                    {event.venue}
                                                </p>
                                                <p className="mt-1 flex items-center gap-1 text-muted-foreground">
                                                    <Clock className="size-3.5" />
                                                    {formatEventDateTime(
                                                        event.startAt,
                                                    )}
                                                </p>
                                            </div>
                                            {event.desk && (
                                                <Badge variant="outline">
                                                    {event.desk}
                                                </Badge>
                                            )}
                                        </div>
                                        <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                            <span>
                                                {event.paidRegistrations}{' '}
                                                peserta lunas
                                            </span>
                                            <span>
                                                {event.handovers} sudah diambil
                                            </span>
                                            <span>
                                                {event.remaining} tersisa
                                            </span>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <div className="space-y-6">
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <CheckCircle2 className="size-5" />
                                    Serah terima terakhir
                                </CardTitle>
                                <CardDescription>
                                    Aktivitas terbaru yang kamu catat.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {recentHandovers.length === 0 ? (
                                    <p className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                                        Belum ada serah terima yang dicatat.
                                    </p>
                                ) : (
                                    recentHandovers.map((handover) => (
                                        <div
                                            key={handover.id}
                                            className="rounded-md border p-3 text-sm"
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div>
                                                    <p className="font-medium">
                                                        {
                                                            handover.participantName
                                                        }
                                                    </p>
                                                    <p className="text-muted-foreground">
                                                        {handover.event} ·{' '}
                                                        {handover.desk}
                                                    </p>
                                                </div>
                                                <Badge variant="outline">
                                                    {handover.bib ??
                                                        'Tanpa BIB'}
                                                </Badge>
                                            </div>
                                            <p className="mt-2 text-xs text-muted-foreground">
                                                {formatEventDateTime(
                                                    handover.handedAt,
                                                )}
                                            </p>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent className="space-y-3 pt-6 text-sm">
                                <p className="text-muted-foreground">
                                    Siap memproses peserta? Buka scanner untuk
                                    memindai QR atau mencari BIB/nama.
                                </p>
                                <Button asChild className="w-full">
                                    <Link href={rpcIndex()}>
                                        <ScanLine />
                                        Buka Scan RPC
                                    </Link>
                                </Button>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}
