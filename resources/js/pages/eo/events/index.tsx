import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AlertCircle, CalendarDays, Plus, Users } from 'lucide-react';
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
import { Label } from '@/components/ui/label';
import {
    formatEventDate,
    localDateTimeToUtcIso,
    paginationLabel,
} from '@/lib/events';
import { show as eventShow } from '@/routes/eo/events';
import { store as storeEvent } from '@/routes/eo/events';
import { apply as organizerApply } from '@/routes/organizer';
import type { EoEventSummary, Paginated } from '@/types';

type Props = {
    events: Paginated<EoEventSummary>;
    cities: Array<{ id: number; name: string }>;
    canCreate: boolean;
    organizerStatus: string | null;
    organizerReviewNote: string | null;
};

const statusLabels: Record<string, string> = {
    draft: 'Draft',
    submitted: 'Menunggu verifikasi',
    revision: 'Perlu revisi',
    published: 'Tayang',
    closed: 'Ditutup',
    finished: 'Selesai',
    cancelled: 'Dibatalkan',
};

export default function EoEventsIndex({
    events,
    cities,
    canCreate,
    organizerStatus,
    organizerReviewNote,
}: Props) {
    const role = usePage<{ auth: { user: { role: string } } }>().props.auth.user
        .role;
    const form = useForm({
        name: '',
        description: '',
        city_id: cities[0]?.id ?? 0,
        start_at: '',
        registration_close: '',
        venue: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            start_at: localDateTimeToUtcIso(data.start_at),
        }));
        form.post(storeEvent.url(), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <>
            <Head title="Panel Penyelenggara" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Panel Penyelenggara
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Kelola event, kategori, kuota, peserta, dan race pack.
                    </p>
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

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <div className="space-y-4">
                        {events.data.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center text-sm text-muted-foreground">
                                    Belum ada event. Buat event pertama dari
                                    formulir di samping.
                                </CardContent>
                            </Card>
                        ) : (
                            events.data.map((event) => (
                                <Card key={event.id}>
                                    <CardHeader className="gap-2">
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <CardTitle className="text-base">
                                                    <Link
                                                        href={eventShow(
                                                            event.id,
                                                        )}
                                                        className="hover:underline"
                                                    >
                                                        {event.name}
                                                    </Link>
                                                </CardTitle>
                                                <CardDescription>
                                                    {event.city} ·{' '}
                                                    {formatEventDate(
                                                        event.startAt,
                                                    )}
                                                </CardDescription>
                                            </div>
                                            <Badge variant="outline">
                                                {statusLabels[event.status] ??
                                                    event.status}
                                            </Badge>
                                        </div>
                                    </CardHeader>
                                    <CardContent className="grid grid-cols-3 gap-3 text-sm">
                                        <div>
                                            <p className="text-muted-foreground">
                                                Peserta aktif
                                            </p>
                                            <p className="flex items-center gap-1 font-semibold">
                                                <Users className="size-4" />
                                                {event.paidRegistrations}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-muted-foreground">
                                                Menunggu bayar
                                            </p>
                                            <p className="font-semibold">
                                                {event.pendingRegistrations}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-muted-foreground">
                                                Race pack diambil
                                            </p>
                                            <p className="font-semibold">
                                                {event.handovers}
                                            </p>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))
                        )}

                        <Pagination links={events.links} total={events.total} />
                    </div>

                    <Card className="h-fit lg:sticky lg:top-24">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Plus className="size-5" />
                                Buat event
                            </CardTitle>
                            <CardDescription>
                                Event baru masuk sebagai draft dan harus
                                diajukan untuk verifikasi.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {!canCreate ? (
                                <p className="text-sm text-muted-foreground">
                                    {role === 'admin'
                                        ? 'Admin dapat mengelola event yang ada. Event baru dibuat oleh penyelenggara.'
                                        : 'Akun penyelenggara belum terverifikasi. Hubungi admin untuk verifikasi.'}
                                </p>
                            ) : (
                                <form onSubmit={submit} className="space-y-3">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">Nama event</Label>
                                        <Input
                                            id="name"
                                            value={form.data.name}
                                            onChange={(event) =>
                                                form.setData(
                                                    'name',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <FieldError
                                            message={form.errors.name}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="city_id">Kota</Label>
                                        <select
                                            id="city_id"
                                            value={form.data.city_id}
                                            onChange={(event) =>
                                                form.setData(
                                                    'city_id',
                                                    Number(event.target.value),
                                                )
                                            }
                                            className="select-input w-full"
                                        >
                                            {cities.map((city) => (
                                                <option
                                                    key={city.id}
                                                    value={city.id}
                                                >
                                                    {city.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="start_at">
                                            Tanggal &amp; jam event
                                        </Label>
                                        <Input
                                            id="start_at"
                                            type="datetime-local"
                                            value={form.data.start_at}
                                            onChange={(event) =>
                                                form.setData(
                                                    'start_at',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <FieldError
                                            message={form.errors.start_at}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="registration_close">
                                            Pendaftaran ditutup
                                        </Label>
                                        <Input
                                            id="registration_close"
                                            type="date"
                                            value={form.data.registration_close}
                                            onChange={(event) =>
                                                form.setData(
                                                    'registration_close',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <FieldError
                                            message={
                                                form.errors.registration_close
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="venue">Lokasi</Label>
                                        <Input
                                            id="venue"
                                            value={form.data.venue}
                                            onChange={(event) =>
                                                form.setData(
                                                    'venue',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <FieldError
                                            message={form.errors.venue}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="description">
                                            Deskripsi
                                        </Label>
                                        <textarea
                                            id="description"
                                            value={form.data.description}
                                            onChange={(event) =>
                                                form.setData(
                                                    'description',
                                                    event.target.value,
                                                )
                                            }
                                            rows={3}
                                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        className="w-full"
                                        disabled={form.processing}
                                    >
                                        <CalendarDays />
                                        {form.processing
                                            ? 'Menyimpan...'
                                            : 'Simpan draft'}
                                    </Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

function FieldError({ message }: { message?: string }) {
    return message ? (
        <p className="text-sm text-destructive">{message}</p>
    ) : null;
}

function Pagination({
    links,
    total,
}: {
    links: Paginated<EoEventSummary>['links'];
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
