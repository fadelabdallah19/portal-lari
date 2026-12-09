import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    CalendarDays,
    Download,
    Mail,
    Plus,
    Save,
    Send,
    Trash2,
    Users,
} from 'lucide-react';
import type { FormEvent } from 'react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    formatEventDate,
    formatEventPrice,
    localDateTimeToUtcIso,
} from '@/lib/events';
import {
    destroy as destroyCategory,
    store as storeCategory,
    update as updateCategory,
} from '@/routes/eo/categories';
import {
    destroy as destroyPriceTier,
    store as storePriceTier,
    update as updatePriceTier,
} from '@/routes/eo/price-tiers';
import {
    destroy as destroyRacepackItem,
    store as storeRacepackItem,
} from '@/routes/eo/racepack-items';
import {
    destroy as destroyPromoCode,
    store as storePromoCode,
} from '@/routes/eo/promo-codes';
import {
    destroy as destroyRpcSlot,
    store as storeRpcSlot,
} from '@/routes/eo/rpc-slots';
import {
    destroy as destroyStaff,
    store as storeStaff,
} from '@/routes/eo/staff';
import { store as requestStaff } from '@/routes/eo/staff-requests';
import { update as updateJerseyStock } from '@/routes/eo/jersey-stocks';
import { store as storeAnnouncement } from '@/routes/eo/announcements';
import { show as eventDocument } from '@/routes/eo/events/documents';
import { exportMethod as exportParticipants } from '@/routes/eo/participants';
import { importMethod as importResults } from '@/routes/eo/results';
import {
    submit as submitEvent,
    update as updateEvent,
} from '@/routes/eo/events';
import {
    racepack as racepackRoute,
    reminders as remindersRoute,
} from '@/routes/eo';
import type {
    EoCategory,
    EoEventDetail,
    EoJerseyStock,
    EoPromoCode,
    EoRpcSlot,
    EoStaff,
    EoStaffRequest,
} from '@/types';

type Props = {
    event: EoEventDetail;
    cities: Array<{ id: number; name: string }>;
    distances: Array<{ id: number; code: string; km: string }>;
    staffCandidates: Array<{ id: number; name: string; email: string }>;
    jerseySizes: string[];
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

export default function EoEventShow({
    event,
    cities,
    distances,
    staffCandidates,
    jerseySizes,
}: Props) {
    const resultsForm = useForm({ results_file: null as File | null });
    const announcementForm = useForm({
        category_id: null as number | null,
        subject: '',
        message: '',
    });

    function submitResults(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        resultsForm.post(importResults.url(event.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => resultsForm.reset(),
        });
    }

    function submitAnnouncement(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        announcementForm.post(storeAnnouncement.url(event.id), {
            preserveScroll: true,
            onSuccess: () => announcementForm.reset(),
        });
    }

    return (
        <>
            <Head title={`Kelola ${event.name}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Panel penyelenggara
                        </p>
                        <h1 className="mt-1 text-2xl font-bold tracking-tight">
                            {event.name}
                        </h1>
                        <p className="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            <CalendarDays className="size-4" />
                            {formatEventDate(event.startAt)} · {event.venue},{' '}
                            {event.city}
                            <Badge variant="outline">
                                {statusLabels[event.status] ?? event.status}
                            </Badge>
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline">
                            <Link href={racepackRoute(event.id)}>
                                Dashboard race pack
                            </Link>
                        </Button>
                        <Button asChild variant="outline">
                            <a href={exportParticipants.url(event.id)}>
                                <Download />
                                Export peserta
                            </a>
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post(remindersRoute.url(event.id))
                            }
                        >
                            <Mail />
                            Kirim pengingat
                        </Button>
                    </div>
                </div>

                {event.status === 'cancelled' && (
                    <div className="rounded-lg border border-destructive/40 bg-destructive/5 p-4 text-sm text-destructive dark:border-destructive/50 dark:bg-destructive/10">
                        <p className="font-medium">
                            Event dibatalkan oleh admin
                        </p>
                        <p className="mt-1">
                            {event.cancellationReason ??
                                'Tidak ada alasan pembatalan yang dicatat.'}
                        </p>
                    </div>
                )}

                {event.reviewNote && (
                    <div className="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        <p className="font-medium">
                            {event.status === 'cancelled'
                                ? 'Catatan admin sebelumnya'
                                : 'Catatan review admin'}
                        </p>
                        <p className="mt-1">{event.reviewNote}</p>
                    </div>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Peserta aktif"
                        value={event.stats.paidRegistrations}
                    />
                    <StatCard
                        label="Menunggu bayar"
                        value={event.stats.pendingRegistrations}
                    />
                    <StatCard
                        label="Race pack diambil"
                        value={event.stats.handovers}
                    />
                    <StatCard
                        label="Pendapatan"
                        value={formatEventPrice(event.stats.revenue)}
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Pendapatan per kategori</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {event.stats.revenueByCategory.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada pembayaran.
                                </p>
                            ) : (
                                event.stats.revenueByCategory.map((item) => (
                                    <div
                                        key={item.category}
                                        className="flex justify-between gap-3 text-sm"
                                    >
                                        <span>{item.category}</span>
                                        <span className="font-medium">
                                            {formatEventPrice(item.revenue)}
                                        </span>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                Pendapatan per metode pembayaran
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {event.stats.revenueByMethod.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada pembayaran.
                                </p>
                            ) : (
                                event.stats.revenueByMethod.map((item) => (
                                    <div
                                        key={item.method}
                                        className="flex justify-between gap-3 text-sm"
                                    >
                                        <span>{item.method}</span>
                                        <span className="font-medium">
                                            {formatEventPrice(item.revenue)}
                                        </span>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Kirim pengumuman</CardTitle>
                        <CardDescription>
                            Kirim email kepada peserta lunas untuk semua
                            kategori atau satu kategori.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submitAnnouncement}
                            className="grid gap-3"
                        >
                            <Label htmlFor="announcement-category">
                                Penerima
                            </Label>
                            <select
                                id="announcement-category"
                                value={
                                    announcementForm.data.category_id ?? 'all'
                                }
                                onChange={(input) =>
                                    announcementForm.setData(
                                        'category_id',
                                        input.target.value === 'all'
                                            ? null
                                            : Number(input.target.value),
                                    )
                                }
                                className="select-input"
                            >
                                <option value="all">Semua peserta lunas</option>
                                {event.categories.map((category) => (
                                    <option
                                        key={category.id}
                                        value={category.id}
                                    >
                                        {category.name}
                                    </option>
                                ))}
                            </select>
                            <Input
                                value={announcementForm.data.subject}
                                onChange={(input) =>
                                    announcementForm.setData(
                                        'subject',
                                        input.target.value,
                                    )
                                }
                                placeholder="Subjek email"
                                aria-label="Subjek pengumuman"
                            />
                            <FieldError
                                message={announcementForm.errors.subject}
                            />
                            <textarea
                                value={announcementForm.data.message}
                                onChange={(input) =>
                                    announcementForm.setData(
                                        'message',
                                        input.target.value,
                                    )
                                }
                                rows={4}
                                className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                placeholder="Isi pengumuman"
                            />
                            <FieldError
                                message={announcementForm.errors.message}
                            />
                            <Button
                                type="submit"
                                disabled={announcementForm.processing}
                            >
                                <Mail />
                                Kirim pengumuman
                            </Button>
                        </form>
                        {event.announcements.length > 0 && (
                            <div className="mt-5 space-y-2 border-t pt-4">
                                <p className="text-sm font-medium">
                                    Riwayat pengumuman
                                </p>
                                {event.announcements.map((announcement) => (
                                    <div
                                        key={announcement.id}
                                        className="flex flex-wrap justify-between gap-2 text-sm"
                                    >
                                        <span>
                                            {announcement.subject} ·{' '}
                                            {announcement.category}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {announcement.recipientCount}{' '}
                                            penerima
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Unggah hasil lomba</CardTitle>
                        <CardDescription>
                            Pilih CSV dengan kolom bib dan finish_time. Waktu
                            harus berformat HH:MM:SS.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submitResults}
                            className="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="results_file">File CSV</Label>
                                <Input
                                    id="results_file"
                                    name="results_file"
                                    type="file"
                                    accept=".csv,text/csv"
                                    onChange={(event) =>
                                        resultsForm.setData(
                                            'results_file',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                                <FieldError
                                    message={resultsForm.errors.results_file}
                                />
                            </div>
                            <Button
                                type="submit"
                                disabled={
                                    resultsForm.processing ||
                                    resultsForm.data.results_file === null
                                }
                            >
                                <Send />
                                {resultsForm.processing
                                    ? 'Mengunggah...'
                                    : 'Impor hasil'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <EventSettings event={event} cities={cities} />

                <CategorySection event={event} distances={distances} />

                <PromoSection event={event} />

                <RpcSection event={event} />

                <StaffSection event={event} staffCandidates={staffCandidates} />

                <JerseySection event={event} jerseySizes={jerseySizes} />
            </div>
        </>
    );
}

function StatCard({ label, value }: { label: string; value: number | string }) {
    return (
        <Card>
            <CardContent className="pt-6">
                <p className="text-xs text-muted-foreground">{label}</p>
                <p className="mt-1 text-2xl font-bold">{value}</p>
            </CardContent>
        </Card>
    );
}

function EventSettings({
    event,
    cities,
}: {
    event: EoEventDetail;
    cities: Props['cities'];
}) {
    const form = useForm({
        name: event.name,
        description: event.description ?? '',
        city_id: event.cityId,
        start_at: toDateTimeLocal(event.startAt),
        registration_close: event.registrationClose,
        venue: event.venue,
        day_schedule: event.daySchedule ?? '',
        gpx_file: null as File | null,
        permit_file: null as File | null,
        medical_plan_file: null as File | null,
    });

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        form.transform((data) => ({
            ...data,
            start_at: localDateTimeToUtcIso(data.start_at),
        }));
        form.patch(updateEvent.url(event.id), {
            preserveScroll: true,
            forceFormData: true,
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Pengaturan event</CardTitle>
                <CardDescription>
                    Perbarui informasi dasar event. Pengajuan verifikasi
                    memerlukan minimal satu kategori.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                    <div className="grid gap-2">
                        <Label>Nama event</Label>
                        <Input
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                        <FieldError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Kota</Label>
                        <select
                            value={form.data.city_id}
                            onChange={(e) =>
                                form.setData('city_id', Number(e.target.value))
                            }
                            className="select-input w-full"
                        >
                            {cities.map((city) => (
                                <option key={city.id} value={city.id}>
                                    {city.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label>Tanggal &amp; jam event</Label>
                        <Input
                            type="datetime-local"
                            value={form.data.start_at}
                            onChange={(e) =>
                                form.setData('start_at', e.target.value)
                            }
                        />
                        <FieldError message={form.errors.start_at} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Pendaftaran ditutup</Label>
                        <Input
                            type="date"
                            value={form.data.registration_close}
                            onChange={(e) =>
                                form.setData(
                                    'registration_close',
                                    e.target.value,
                                )
                            }
                        />
                        <FieldError message={form.errors.registration_close} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Lokasi</Label>
                        <Input
                            value={form.data.venue}
                            onChange={(e) =>
                                form.setData('venue', e.target.value)
                            }
                        />
                        <FieldError message={form.errors.venue} />
                    </div>
                    <div className="grid gap-2">
                        <Label>File rute GPX</Label>
                        <Input
                            type="file"
                            accept=".gpx,.xml"
                            onChange={(e) =>
                                form.setData(
                                    'gpx_file',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                        {event.documents.gpx && (
                            <a
                                className="text-xs text-primary underline"
                                href={eventDocument.url({
                                    event: event.id,
                                    document: 'gpx',
                                })}
                            >
                                Lihat file GPX saat ini
                            </a>
                        )}
                        <FieldError message={form.errors.gpx_file} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Dokumen izin keramaian</Label>
                        <Input
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            onChange={(e) =>
                                form.setData(
                                    'permit_file',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                        {event.documents.permit && (
                            <a
                                className="text-xs text-primary underline"
                                href={eventDocument.url({
                                    event: event.id,
                                    document: 'permit',
                                })}
                            >
                                Lihat izin saat ini
                            </a>
                        )}
                        <FieldError message={form.errors.permit_file} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Rencana medis</Label>
                        <Input
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            onChange={(e) =>
                                form.setData(
                                    'medical_plan_file',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                        {event.documents.medical_plan && (
                            <a
                                className="text-xs text-primary underline"
                                href={eventDocument.url({
                                    event: event.id,
                                    document: 'medical_plan',
                                })}
                            >
                                Lihat rencana medis saat ini
                            </a>
                        )}
                        <FieldError message={form.errors.medical_plan_file} />
                    </div>
                    <div className="grid gap-2 sm:col-span-2">
                        <Label>Deskripsi</Label>
                        <textarea
                            value={form.data.description}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                            rows={3}
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                        />
                    </div>
                    <div className="grid gap-2 sm:col-span-2">
                        <Label>Jadwal hari H</Label>
                        <textarea
                            value={form.data.day_schedule}
                            onChange={(e) =>
                                form.setData('day_schedule', e.target.value)
                            }
                            rows={4}
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                            placeholder="05.00 Registrasi · 06.00 Start · 09.00 Penutupan"
                        />
                        <FieldError message={form.errors.day_schedule} />
                    </div>
                    <div className="flex flex-wrap gap-2 sm:col-span-2">
                        <Button
                            type="submit"
                            disabled={
                                form.processing || event.status === 'cancelled'
                            }
                        >
                            <Save />
                            Simpan perubahan
                        </Button>
                        {event.status !== 'submitted' &&
                            event.status !== 'published' &&
                            event.status !== 'cancelled' && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        router.post(submitEvent.url(event.id))
                                    }
                                >
                                    <Send />
                                    Ajukan verifikasi
                                </Button>
                            )}
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}

function CategorySection({
    event,
    distances,
}: {
    event: EoEventDetail;
    distances: Props['distances'];
}) {
    const form = useForm({
        distance_id: distances[0]?.id ?? 0,
        name: '',
        bib_prefix: '',
        quota: 100,
        min_age: 17,
        cutoff_minutes: 180,
    });

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        form.post(storeCategory.url(event.id), {
            preserveScroll: true,
            onSuccess: () => form.reset('name', 'bib_prefix'),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Kategori dan kuota</CardTitle>
                <CardDescription>
                    Kuota per kategori dilindungi transaksi dan row lock saat
                    checkout.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {event.categories.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Belum ada kategori.
                    </p>
                ) : (
                    event.categories.map((category) => (
                        <CategoryCard
                            key={category.id}
                            eventId={event.id}
                            category={category}
                            distances={distances}
                        />
                    ))
                )}

                <form
                    onSubmit={submit}
                    className="grid gap-3 rounded-lg border p-4 sm:grid-cols-3"
                >
                    <div className="grid gap-2">
                        <Label>Jarak</Label>
                        <select
                            value={form.data.distance_id}
                            onChange={(e) =>
                                form.setData(
                                    'distance_id',
                                    Number(e.target.value),
                                )
                            }
                            className="select-input w-full"
                        >
                            {distances.map((distance) => (
                                <option key={distance.id} value={distance.id}>
                                    {distance.code} · {Number(distance.km)} km
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label>Nama kategori</Label>
                        <Input
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            placeholder="10K Umum"
                        />
                        <FieldError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Prefix BIB</Label>
                        <Input
                            value={form.data.bib_prefix}
                            onChange={(e) =>
                                form.setData('bib_prefix', e.target.value)
                            }
                            placeholder="10"
                        />
                        <FieldError message={form.errors.bib_prefix} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Kuota</Label>
                        <Input
                            type="number"
                            value={form.data.quota}
                            onChange={(e) =>
                                form.setData('quota', Number(e.target.value))
                            }
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label>Usia minimum</Label>
                        <Input
                            type="number"
                            value={form.data.min_age}
                            onChange={(e) =>
                                form.setData('min_age', Number(e.target.value))
                            }
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label>Cutoff (menit)</Label>
                        <Input
                            type="number"
                            value={form.data.cutoff_minutes}
                            onChange={(e) =>
                                form.setData(
                                    'cutoff_minutes',
                                    Number(e.target.value),
                                )
                            }
                        />
                    </div>
                    <Button
                        type="submit"
                        className="sm:col-span-3"
                        disabled={form.processing}
                    >
                        <Plus />
                        Tambah kategori
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

function CategoryCard({
    eventId,
    category,
    distances,
}: {
    eventId: number;
    category: EoCategory;
    distances: Props['distances'];
}) {
    const [isEditing, setIsEditing] = useState(false);
    const priceForm = useForm({
        label: 'normal',
        price: 250000,
        starts_on: '',
        ends_on: '',
    });
    const itemForm = useForm({ name: '' });
    const editForm = useForm({
        distance_id: category.distanceId,
        name: category.name,
        bib_prefix: category.bibPrefix,
        quota: category.quota,
        min_age: category.minAge,
        cutoff_minutes: category.cutoffMinutes ?? 180,
    });

    function submitEdit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        editForm.patch(
            updateCategory.url({
                event: eventId,
                category: category.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => setIsEditing(false),
            },
        );
    }

    function submitPrice(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        priceForm.post(
            storePriceTier.url({ event: eventId, category: category.id }),
            { preserveScroll: true },
        );
    }

    function submitItem(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        itemForm.post(
            storeRacepackItem.url({
                event: eventId,
                category: category.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => itemForm.reset(),
            },
        );
    }

    return (
        <div className="rounded-lg border p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p className="font-medium">
                        {category.name}{' '}
                        <span className="text-sm text-muted-foreground">
                            · {category.distance}
                        </span>
                    </p>
                    <p className="text-sm text-muted-foreground">
                        Kuota {category.quota} · sisa {category.remainingQuota}{' '}
                        · BIB {category.bibPrefix}
                    </p>
                </div>
                <div className="flex items-center gap-1">
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => setIsEditing((editing) => !editing)}
                    >
                        <Save />
                        {isEditing ? 'Batal' : 'Edit'}
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => {
                            if (
                                window.confirm(
                                    `Hapus kategori ${category.name}?`,
                                )
                            ) {
                                router.delete(
                                    destroyCategory.url({
                                        event: eventId,
                                        category: category.id,
                                    }),
                                );
                            }
                        }}
                    >
                        <Trash2 />
                        Hapus
                    </Button>
                </div>
            </div>

            {isEditing && (
                <form
                    onSubmit={submitEdit}
                    className="mt-4 grid gap-3 rounded-lg border p-4 sm:grid-cols-3"
                >
                    <div className="grid gap-2">
                        <Label>Jarak</Label>
                        <select
                            value={editForm.data.distance_id}
                            onChange={(e) =>
                                editForm.setData(
                                    'distance_id',
                                    Number(e.target.value),
                                )
                            }
                            className="select-input w-full"
                        >
                            {distances.map((distance) => (
                                <option key={distance.id} value={distance.id}>
                                    {distance.code} · {Number(distance.km)} km
                                </option>
                            ))}
                        </select>
                        <FieldError message={editForm.errors.distance_id} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Nama kategori</Label>
                        <Input
                            value={editForm.data.name}
                            onChange={(e) =>
                                editForm.setData('name', e.target.value)
                            }
                        />
                        <FieldError message={editForm.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Prefix BIB</Label>
                        <Input
                            value={editForm.data.bib_prefix}
                            onChange={(e) =>
                                editForm.setData('bib_prefix', e.target.value)
                            }
                        />
                        <FieldError message={editForm.errors.bib_prefix} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Kuota</Label>
                        <Input
                            type="number"
                            value={editForm.data.quota}
                            onChange={(e) =>
                                editForm.setData(
                                    'quota',
                                    Number(e.target.value),
                                )
                            }
                        />
                        <FieldError message={editForm.errors.quota} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Usia minimum</Label>
                        <Input
                            type="number"
                            value={editForm.data.min_age}
                            onChange={(e) =>
                                editForm.setData(
                                    'min_age',
                                    Number(e.target.value),
                                )
                            }
                        />
                        <FieldError message={editForm.errors.min_age} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Cutoff (menit)</Label>
                        <Input
                            type="number"
                            value={editForm.data.cutoff_minutes}
                            onChange={(e) =>
                                editForm.setData(
                                    'cutoff_minutes',
                                    Number(e.target.value),
                                )
                            }
                        />
                        <FieldError message={editForm.errors.cutoff_minutes} />
                    </div>
                    <Button
                        type="submit"
                        className="sm:col-span-3"
                        disabled={editForm.processing}
                    >
                        <Save />
                        Simpan kategori
                    </Button>
                </form>
            )}

            <div className="mt-4 grid gap-4 lg:grid-cols-2">
                <div className="space-y-2">
                    <p className="text-sm font-medium">Harga</p>
                    {category.priceTiers.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Belum ada harga.
                        </p>
                    ) : (
                        category.priceTiers.map((priceTier) => (
                            <PriceTierRow
                                key={priceTier.id}
                                eventId={eventId}
                                categoryId={category.id}
                                priceTier={priceTier}
                            />
                        ))
                    )}

                    <form
                        onSubmit={submitPrice}
                        className="grid gap-2 rounded-md border p-3 sm:grid-cols-2"
                    >
                        <select
                            value={priceForm.data.label}
                            onChange={(e) =>
                                priceForm.setData('label', e.target.value)
                            }
                            className="select-input"
                        >
                            <option value="early_bird">Early bird</option>
                            <option value="normal">Normal</option>
                        </select>
                        <Input
                            type="number"
                            value={priceForm.data.price}
                            onChange={(e) =>
                                priceForm.setData(
                                    'price',
                                    Number(e.target.value),
                                )
                            }
                            placeholder="Harga"
                        />
                        <Input
                            type="date"
                            value={priceForm.data.starts_on}
                            onChange={(e) =>
                                priceForm.setData('starts_on', e.target.value)
                            }
                        />
                        <Input
                            type="date"
                            value={priceForm.data.ends_on}
                            onChange={(e) =>
                                priceForm.setData('ends_on', e.target.value)
                            }
                        />
                        <Button
                            type="submit"
                            size="sm"
                            className="sm:col-span-2"
                            disabled={priceForm.processing}
                        >
                            Tambah harga
                        </Button>
                    </form>
                </div>

                <div className="space-y-2">
                    <p className="text-sm font-medium">Isi race pack</p>
                    <div className="flex flex-wrap gap-2">
                        {category.racepackItems.map((item) => (
                            <Badge key={item.id} variant="secondary">
                                {item.name}
                                <button
                                    type="button"
                                    className="ml-1 text-muted-foreground hover:text-destructive"
                                    onClick={() =>
                                        router.delete(
                                            destroyRacepackItem.url({
                                                event: eventId,
                                                category: category.id,
                                                racepackItem: item.id,
                                            }),
                                        )
                                    }
                                >
                                    ×
                                </button>
                            </Badge>
                        ))}
                    </div>
                    <form onSubmit={submitItem} className="flex gap-2">
                        <Input
                            value={itemForm.data.name}
                            onChange={(e) =>
                                itemForm.setData('name', e.target.value)
                            }
                            placeholder="Jersey, medali, ..."
                        />
                        <Button
                            type="submit"
                            size="icon"
                            disabled={itemForm.processing}
                        >
                            <Plus />
                        </Button>
                    </form>
                </div>
            </div>
        </div>
    );
}

function PriceTierRow({
    eventId,
    categoryId,
    priceTier,
}: {
    eventId: number;
    categoryId: number;
    priceTier: EoCategory['priceTiers'][number];
}) {
    const [editing, setEditing] = useState(false);
    const form = useForm({
        label: priceTier.label,
        price: priceTier.price,
        starts_on: priceTier.startsOn,
        ends_on: priceTier.endsOn,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.patch(
            updatePriceTier.url({
                event: eventId,
                category: categoryId,
                priceTier: priceTier.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => setEditing(false),
            },
        );
    }

    if (editing) {
        return (
            <form
                onSubmit={submit}
                className="grid gap-2 rounded-md border p-3 sm:grid-cols-2"
            >
                <select
                    value={form.data.label}
                    onChange={(event) =>
                        form.setData('label', event.target.value)
                    }
                    className="select-input"
                >
                    <option value="early_bird">Early bird</option>
                    <option value="normal">Normal</option>
                </select>
                <Input
                    type="number"
                    value={form.data.price}
                    onChange={(event) =>
                        form.setData('price', Number(event.target.value))
                    }
                    aria-label="Harga"
                />
                <Input
                    type="date"
                    value={form.data.starts_on}
                    onChange={(event) =>
                        form.setData('starts_on', event.target.value)
                    }
                    aria-label="Mulai berlaku"
                />
                <Input
                    type="date"
                    value={form.data.ends_on}
                    onChange={(event) =>
                        form.setData('ends_on', event.target.value)
                    }
                    aria-label="Akhir berlaku"
                />
                <FieldError
                    message={
                        form.errors.label ??
                        form.errors.price ??
                        form.errors.starts_on ??
                        form.errors.ends_on
                    }
                />
                <div className="flex gap-2 sm:col-span-2">
                    <Button type="submit" size="sm" disabled={form.processing}>
                        Simpan
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={() => setEditing(false)}
                    >
                        Batal
                    </Button>
                </div>
            </form>
        );
    }

    return (
        <div className="flex items-center justify-between gap-2 rounded-md border px-3 py-2 text-sm">
            <div>
                <p className="font-medium">
                    {priceTier.label === 'early_bird' ? 'Early bird' : 'Normal'}{' '}
                    · {formatEventPrice(priceTier.price)}
                </p>
                <p className="text-xs text-muted-foreground">
                    {formatEventDate(priceTier.startsOn)} –{' '}
                    {formatEventDate(priceTier.endsOn)}
                </p>
            </div>
            <div className="flex gap-1">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => setEditing(true)}
                >
                    Edit
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={() =>
                        router.delete(
                            destroyPriceTier.url({
                                event: eventId,
                                category: categoryId,
                                priceTier: priceTier.id,
                            }),
                        )
                    }
                >
                    <Trash2 />
                </Button>
            </div>
        </div>
    );
}

function PromoSection({ event }: { event: EoEventDetail }) {
    const form = useForm({
        code: '',
        type: 'percent',
        value: 10,
        max_use: 100,
    });

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        form.post(storePromoCode.url(event.id), {
            preserveScroll: true,
            onSuccess: () => form.reset('code'),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Kode promo</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                {event.promoCodes.map((promoCode: EoPromoCode) => (
                    <div
                        key={promoCode.id}
                        className="flex flex-wrap items-center justify-between gap-2 rounded-md border px-3 py-2 text-sm"
                    >
                        <div>
                            <p className="font-mono font-medium">
                                {promoCode.code}
                            </p>
                            <p className="text-muted-foreground">
                                {promoCode.type === 'percent'
                                    ? `${promoCode.value}%`
                                    : formatEventPrice(promoCode.value)}{' '}
                                · dipakai {promoCode.used}
                                {promoCode.maxUse
                                    ? ` / ${promoCode.maxUse}`
                                    : ''}
                            </p>
                        </div>
                        <Button
                            variant="ghost"
                            size="icon"
                            onClick={() =>
                                router.delete(
                                    destroyPromoCode.url({
                                        event: event.id,
                                        promoCode: promoCode.id,
                                    }),
                                )
                            }
                        >
                            <Trash2 />
                        </Button>
                    </div>
                ))}

                <form
                    onSubmit={submit}
                    className="grid gap-3 rounded-lg border p-4 sm:grid-cols-5"
                >
                    <Input
                        value={form.data.code}
                        onChange={(e) =>
                            form.setData('code', e.target.value.toUpperCase())
                        }
                        placeholder="KODE"
                    />
                    <select
                        value={form.data.type}
                        onChange={(e) => form.setData('type', e.target.value)}
                        className="select-input"
                    >
                        <option value="percent">Persen</option>
                        <option value="nominal">Nominal</option>
                    </select>
                    <Input
                        type="number"
                        value={form.data.value}
                        onChange={(e) =>
                            form.setData('value', Number(e.target.value))
                        }
                    />
                    <Input
                        type="number"
                        value={form.data.max_use}
                        onChange={(e) =>
                            form.setData('max_use', Number(e.target.value))
                        }
                    />
                    <Button type="submit" disabled={form.processing}>
                        <Plus />
                        Tambah
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

function RpcSection({ event }: { event: EoEventDetail }) {
    const form = useForm({
        start_at: '',
        end_at: '',
        location: '',
        capacity: 100,
    });

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        form.transform((data) => ({
            ...data,
            start_at: localDateTimeToUtcIso(data.start_at),
            end_at: localDateTimeToUtcIso(data.end_at),
        }));
        form.post(storeRpcSlot.url(event.id), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Slot pengambilan race pack</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                {event.rpcSlots.map((slot: EoRpcSlot) => (
                    <div
                        key={slot.id}
                        className="flex flex-wrap items-center justify-between gap-2 rounded-md border px-3 py-2 text-sm"
                    >
                        <div>
                            <p className="font-medium">{slot.location}</p>
                            <p className="text-muted-foreground">
                                {formatEventDate(slot.startAt)} · kapasitas{' '}
                                {slot.capacity} · sisa {slot.remainingCapacity}
                            </p>
                        </div>
                        <Button
                            variant="ghost"
                            size="icon"
                            onClick={() =>
                                router.delete(
                                    destroyRpcSlot.url({
                                        event: event.id,
                                        rpcSlot: slot.id,
                                    }),
                                )
                            }
                        >
                            <Trash2 />
                        </Button>
                    </div>
                ))}

                <form
                    onSubmit={submit}
                    className="grid gap-3 rounded-lg border p-4 sm:grid-cols-5"
                >
                    <Input
                        type="datetime-local"
                        value={form.data.start_at}
                        onChange={(e) =>
                            form.setData('start_at', e.target.value)
                        }
                    />
                    <Input
                        type="datetime-local"
                        value={form.data.end_at}
                        onChange={(e) => form.setData('end_at', e.target.value)}
                    />
                    <Input
                        value={form.data.location}
                        onChange={(e) =>
                            form.setData('location', e.target.value)
                        }
                        placeholder="Lokasi"
                    />
                    <Input
                        type="number"
                        value={form.data.capacity}
                        onChange={(e) =>
                            form.setData('capacity', Number(e.target.value))
                        }
                    />
                    <Button type="submit" disabled={form.processing}>
                        <Plus />
                        Tambah
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

function StaffSection({
    event,
    staffCandidates,
}: {
    event: EoEventDetail;
    staffCandidates: Props['staffCandidates'];
}) {
    const form = useForm({
        user_id: staffCandidates[0]?.id ?? 0,
        desk: 'Meja 1',
    });
    const requestForm = useForm({
        name: '',
        email: '',
        desk: 'Meja 1',
    });

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        form.post(storeStaff.url(event.id), {
            preserveScroll: true,
        });
    }

    function submitRequest(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        requestForm.post(requestStaff.url(event.id), {
            preserveScroll: true,
            onSuccess: () => requestForm.reset(),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Petugas RPC</CardTitle>
                <CardDescription>
                    Petugas hanya dapat memindai peserta pada event yang
                    ditugaskan. Jika petugas belum punya akses RPC, ajukan lewat
                    form di bawah untuk disetujui admin.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {event.staff.map((staff: EoStaff) => (
                    <div
                        key={staff.id}
                        className="flex flex-wrap items-center justify-between gap-2 rounded-md border px-3 py-2 text-sm"
                    >
                        <div>
                            <p className="font-medium">{staff.name}</p>
                            <p className="text-muted-foreground">
                                {staff.email} · {staff.desk}
                            </p>
                        </div>
                        <Button
                            variant="ghost"
                            size="icon"
                            onClick={() =>
                                router.delete(
                                    destroyStaff.url({
                                        event: event.id,
                                        staffAssignment: staff.id,
                                    }),
                                )
                            }
                        >
                            <Trash2 />
                        </Button>
                    </div>
                ))}

                <form
                    onSubmit={submit}
                    className="grid gap-3 rounded-lg border p-4 sm:grid-cols-3"
                >
                    <select
                        value={form.data.user_id}
                        onChange={(e) =>
                            form.setData('user_id', Number(e.target.value))
                        }
                        className="select-input"
                    >
                        {staffCandidates.map((candidate) => (
                            <option key={candidate.id} value={candidate.id}>
                                {candidate.name} · {candidate.email}
                            </option>
                        ))}
                    </select>
                    <Input
                        value={form.data.desk}
                        onChange={(e) => form.setData('desk', e.target.value)}
                        placeholder="Meja"
                    />
                    <Button type="submit" disabled={form.processing}>
                        <Users />
                        Tugaskan
                    </Button>
                </form>

                <div className="space-y-3 rounded-lg border border-dashed p-4">
                    <div>
                        <p className="font-medium">Ajukan petugas baru</p>
                        <p className="text-sm text-muted-foreground">
                            Petugas tanpa akun akan dibuatkan akun setelah
                            disetujui admin.
                        </p>
                    </div>

                    <form
                        onSubmit={submitRequest}
                        className="grid gap-3 sm:grid-cols-4"
                    >
                        <Input
                            value={requestForm.data.name}
                            onChange={(e) =>
                                requestForm.setData('name', e.target.value)
                            }
                            placeholder="Nama petugas"
                        />
                        <Input
                            type="email"
                            value={requestForm.data.email}
                            onChange={(e) =>
                                requestForm.setData('email', e.target.value)
                            }
                            placeholder="Email petugas"
                        />
                        <Input
                            value={requestForm.data.desk}
                            onChange={(e) =>
                                requestForm.setData('desk', e.target.value)
                            }
                            placeholder="Meja"
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={requestForm.processing}
                        >
                            <Plus />
                            Ajukan
                        </Button>
                    </form>

                    {requestForm.errors.name && (
                        <p className="text-sm text-destructive">
                            {requestForm.errors.name}
                        </p>
                    )}
                    {requestForm.errors.email && (
                        <p className="text-sm text-destructive">
                            {requestForm.errors.email}
                        </p>
                    )}
                    {requestForm.errors.desk && (
                        <p className="text-sm text-destructive">
                            {requestForm.errors.desk}
                        </p>
                    )}

                    {event.staffRequests.length > 0 && (
                        <div className="space-y-2 pt-2">
                            <p className="text-sm font-medium">
                                Pengajuan petugas
                            </p>
                            {event.staffRequests.map(
                                (staffRequest: EoStaffRequest) => (
                                    <div
                                        key={staffRequest.id}
                                        className="rounded-md border bg-muted/20 px-3 py-2 text-sm"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div>
                                                <p className="font-medium">
                                                    {staffRequest.name}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    {staffRequest.email} ·{' '}
                                                    {staffRequest.desk}
                                                </p>
                                                {staffRequest.reviewNote && (
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        Catatan admin:{' '}
                                                        {
                                                            staffRequest.reviewNote
                                                        }
                                                    </p>
                                                )}
                                            </div>
                                            <Badge
                                                variant={
                                                    staffRequest.status ===
                                                    'approved'
                                                        ? 'default'
                                                        : staffRequest.status ===
                                                            'rejected'
                                                          ? 'destructive'
                                                          : 'outline'
                                                }
                                            >
                                                {staffRequest.status ===
                                                'approved'
                                                    ? 'Disetujui'
                                                    : staffRequest.status ===
                                                        'rejected'
                                                      ? 'Ditolak'
                                                      : 'Menunggu admin'}
                                            </Badge>
                                        </div>
                                    </div>
                                ),
                            )}
                        </div>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

function JerseySection({
    event,
    jerseySizes,
}: {
    event: EoEventDetail;
    jerseySizes: string[];
}) {
    const initialStocks = jerseySizes.map((size) => {
        const existing = event.jerseyStocks.find(
            (stock: EoJerseyStock) => stock.size === size,
        );

        return {
            size,
            prepared: existing?.prepared ?? 0,
        };
    });

    const form = useForm({ stocks: initialStocks });

    function updatePrepared(size: string, prepared: number) {
        form.setData(
            'stocks',
            form.data.stocks.map((stock) =>
                stock.size === size ? { ...stock, prepared } : stock,
            ),
        );
    }

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault();
        form.patch(updateJerseyStock.url(event.id), {
            preserveScroll: true,
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Rekap jersey</CardTitle>
                <CardDescription>
                    Jumlah stok yang disiapkan per ukuran.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="space-y-3">
                    <div className="grid gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        {form.data.stocks.map((stock) => {
                            const existing = event.jerseyStocks.find(
                                (item) => item.size === stock.size,
                            );

                            return (
                                <div
                                    key={stock.size}
                                    className="rounded-md border p-3"
                                >
                                    <Label>{stock.size}</Label>
                                    <Input
                                        type="number"
                                        value={stock.prepared}
                                        onChange={(e) =>
                                            updatePrepared(
                                                stock.size,
                                                Number(e.target.value),
                                            )
                                        }
                                        className="mt-2"
                                    />
                                    {existing && (
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Terpakai {existing.issued} · sisa{' '}
                                            {existing.remaining}
                                        </p>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                    <Button type="submit" disabled={form.processing}>
                        <Save />
                        Simpan stok
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

function FieldError({ message }: { message?: string }) {
    return message ? (
        <p className="text-sm text-destructive">{message}</p>
    ) : null;
}

function toDateTimeLocal(iso: string): string {
    const date = new Date(iso);
    const offset = date.getTimezoneOffset();
    const local = new Date(date.getTime() - offset * 60 * 1000);

    return local.toISOString().slice(0, 16);
}
