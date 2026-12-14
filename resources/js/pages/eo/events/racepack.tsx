import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Download, PackageCheck, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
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
import { formatEventDate, formatEventDateTime } from '@/lib/events';
import { show as eventShow } from '@/routes/eo/events';
import { proof as handoverProof } from '@/routes/eo/handovers';
import { exportMethod as exportParticipants } from '@/routes/eo/participants';
import { update as updateRacepackStatus } from '@/routes/eo/racepack-status';
import type { EoRacepackRegistration } from '@/types';

type Props = {
    event: {
        id: number;
        slug: string;
        name: string;
        startAt: string;
        venue: string;
    };
    registrations: EoRacepackRegistration[];
    stats: {
        total: number;
        handedOver: number;
    };
};

export default function EoRacepack({ event, registrations, stats }: Props) {
    const [query, setQuery] = useState('');

    const filtered = useMemo(() => {
        const normalized = query.trim().toLowerCase();

        if (normalized === '') {
            return registrations;
        }

        return registrations.filter(
            (registration) =>
                registration.name.toLowerCase().includes(normalized) ||
                (registration.bib ?? '').toLowerCase().includes(normalized) ||
                registration.category.toLowerCase().includes(normalized),
        );
    }, [query, registrations]);

    const remaining = stats.total - stats.handedOver;

    return (
        <>
            <Head title={`Race pack ${event.name}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <Link
                    href={eventShow(event.id)}
                    className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Kembali ke kelola event
                </Link>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Dashboard race pack
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {event.name} · {formatEventDate(event.startAt)} ·{' '}
                            {event.venue}
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <a href={exportParticipants.url(event.id)}>
                            <Download />
                            Export CSV
                        </a>
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-muted-foreground">
                                Total peserta lunas
                            </p>
                            <p className="mt-1 text-2xl font-bold">
                                {stats.total}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-muted-foreground">
                                Sudah diambil
                            </p>
                            <p className="mt-1 text-2xl font-bold">
                                {stats.handedOver}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-xs text-muted-foreground">
                                Belum diambil
                            </p>
                            <p className="mt-1 text-2xl font-bold">
                                {remaining}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <PackageCheck className="size-5" />
                            Daftar race pack
                        </CardTitle>
                        <CardDescription>
                            Cari berdasarkan nama, BIB, atau kategori.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder="Cari peserta..."
                                className="pl-9"
                            />
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="px-2 py-2 font-medium">
                                            BIB
                                        </th>
                                        <th className="px-2 py-2 font-medium">
                                            Nama
                                        </th>
                                        <th className="px-2 py-2 font-medium">
                                            Kategori
                                        </th>
                                        <th className="px-2 py-2 font-medium">
                                            Jersey
                                        </th>
                                        <th className="px-2 py-2 font-medium">
                                            RPC
                                        </th>
                                        <th className="px-2 py-2 font-medium">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {filtered.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="px-2 py-8 text-center text-muted-foreground"
                                            >
                                                Tidak ada peserta yang cocok.
                                            </td>
                                        </tr>
                                    ) : (
                                        filtered.map((registration) => (
                                            <tr
                                                key={registration.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="px-2 py-2 font-mono font-medium">
                                                    {registration.bib ?? '-'}
                                                </td>
                                                <td className="px-2 py-2">
                                                    {registration.name}
                                                </td>
                                                <td className="px-2 py-2">
                                                    {registration.category}
                                                </td>
                                                <td className="px-2 py-2">
                                                    {registration.jerseySize}
                                                </td>
                                                <td className="px-2 py-2 text-muted-foreground">
                                                    {registration.rpcLocation ??
                                                        '-'}
                                                </td>
                                                <td className="px-2 py-2">
                                                    {registration.handedOverAt ? (
                                                        <div>
                                                            <Badge variant="default">
                                                                Diambil
                                                            </Badge>
                                                            <p className="mt-1 text-xs text-muted-foreground">
                                                                {
                                                                    registration.receiverName
                                                                }{' '}
                                                                ·{' '}
                                                                {formatEventDateTime(
                                                                    registration.handedOverAt,
                                                                )}
                                                            </p>
                                                            {registration.proofAvailable &&
                                                                registration.handoverId !==
                                                                    null && (
                                                                    <Button
                                                                        asChild
                                                                        variant="outline"
                                                                        size="sm"
                                                                        className="mt-2"
                                                                    >
                                                                        <a
                                                                            href={handoverProof.url(
                                                                                {
                                                                                    event: event.id,
                                                                                    handover:
                                                                                        registration.handoverId,
                                                                                },
                                                                            )}
                                                                            target="_blank"
                                                                            rel="noreferrer"
                                                                        >
                                                                            <Download />
                                                                            Bukti
                                                                        </a>
                                                                    </Button>
                                                                )}
                                                        </div>
                                                    ) : (
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <Badge variant="outline">
                                                                {
                                                                    {
                                                                        paid: 'Lunas',
                                                                        prepared:
                                                                            'Disiapkan',
                                                                        ready: 'Siap diambil',
                                                                        collected:
                                                                            'Sudah diambil',
                                                                    }[
                                                                        registration
                                                                            .racepackStatus
                                                                    ]
                                                                }
                                                            </Badge>
                                                            {registration.racepackStatus !==
                                                                'ready' && (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() => {
                                                                        const status =
                                                                            registration.racepackStatus ===
                                                                            'paid'
                                                                                ? 'prepared'
                                                                                : 'ready';
                                                                        router.patch(
                                                                            updateRacepackStatus.url(
                                                                                {
                                                                                    event: event.id,
                                                                                    registration:
                                                                                        registration.id,
                                                                                },
                                                                            ),
                                                                            {
                                                                                status,
                                                                            },
                                                                            {
                                                                                preserveScroll: true,
                                                                            },
                                                                        );
                                                                    }}
                                                                >
                                                                    {registration.racepackStatus ===
                                                                    'paid'
                                                                        ? 'Tandai disiapkan'
                                                                        : 'Tandai siap diambil'}
                                                                </Button>
                                                            )}
                                                        </div>
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
