import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import {
    ArrowLeft,
    CalendarDays,
    Clock,
    MapPin,
    Route,
    ShieldCheck,
    Ticket,
    Trophy,
    Users,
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
import {
    eventStatusClasses,
    formatEventDate,
    formatEventDateTime,
    formatEventPrice,
    quotaPercentage,
} from '@/lib/events';
import { cn } from '@/lib/utils';
import {
    index as eventsIndex,
    results as publicResults,
    routeFile as publicRouteFile,
} from '@/routes/events';
import { create as checkoutCreate } from '@/routes/events/checkout';
import type { EventCategoryDetail, EventDetail } from '@/types';

type Props = {
    event: EventDetail;
};

export default function EventShow({ event }: Props) {
    const isOrganizer = event.isOrganizer;
    const canRegister =
        !isOrganizer &&
        (event.status.value === 'open' || event.status.value === 'early_bird');
    const firstAvailableCategory = event.categories.find(
        (category) =>
            category.remainingQuota > 0 &&
            category.priceTiers.some((priceTier) => priceTier.isActive),
    );
    const remainingPercentage = quotaPercentage(
        event.remainingQuota,
        event.totalQuota,
    );

    return (
        <>
            <Head title={event.name} />

            <section className="border-b bg-muted/30">
                <div className="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:py-12">
                    <Link
                        href={eventsIndex()}
                        className="inline-flex items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Kembali ke direktori
                    </Link>

                    <div className="mt-5 flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-3">
                                <Badge
                                    variant="outline"
                                    className={cn(
                                        eventStatusClasses[event.status.value],
                                    )}
                                >
                                    {event.status.label}
                                </Badge>
                                <span className="text-sm text-muted-foreground">
                                    oleh {event.organizer}
                                </span>
                            </div>

                            <h1 className="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">
                                {event.name}
                            </h1>
                            <p className="mt-3 max-w-3xl text-muted-foreground">
                                {event.description}
                            </p>
                        </div>

                        <div className="shrink-0 rounded-xl border bg-background p-4 shadow-sm lg:min-w-56">
                            <p className="text-xs text-muted-foreground">
                                Mulai dari
                            </p>
                            <p className="text-2xl font-bold">
                                {formatEventPrice(event.startingPrice)}
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Sisa {event.remainingQuota} dari{' '}
                                {event.totalQuota} slot
                            </p>
                        </div>
                    </div>

                    <div className="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-muted-foreground">
                        <span className="inline-flex items-center gap-2">
                            <CalendarDays className="size-4" />
                            {formatEventDate(event.startAt)}
                        </span>
                        <span className="inline-flex items-center gap-2">
                            <MapPin className="size-4" />
                            {event.venue}, {event.city}
                        </span>
                        <span className="inline-flex items-center gap-2">
                            <Clock className="size-4" />
                            Pendaftaran ditutup{' '}
                            {formatEventDate(event.registrationClose)}
                        </span>
                    </div>
                </div>
            </section>

            <div className="mx-auto grid w-full max-w-6xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:py-10">
                <div className="min-w-0 space-y-8">
                    <section>
                        <h2 className="text-xl font-semibold">Kategori lari</h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Pilih kategori sesuai jarak dan usia minimum. Harga
                            otomatis mengikuti periode tier yang sedang aktif.
                        </p>

                        <div className="mt-4 space-y-4">
                            {event.categories.map((category) => (
                                <CategoryCard
                                    key={category.id}
                                    category={category}
                                    eventSlug={event.slug}
                                    canRegister={canRegister}
                                    isOrganizer={isOrganizer}
                                />
                            ))}
                        </div>
                    </section>

                    <section>
                        <h2 className="text-xl font-semibold">Jadwal hari H</h2>
                        {event.daySchedule ? (
                            <Card className="mt-4">
                                <CardContent className="py-5 text-sm whitespace-pre-wrap">
                                    {event.daySchedule}
                                </CardContent>
                            </Card>
                        ) : (
                            <p className="mt-2 text-sm text-muted-foreground">
                                Jadwal hari H belum diumumkan.
                            </p>
                        )}
                    </section>

                    <section>
                        <h2 className="text-xl font-semibold">
                            Jadwal pengambilan race pack
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Pilih slot RPC saat pendaftaran. Kapasitas dapat
                            berubah sesuai jumlah peserta.
                        </p>

                        {event.rpcSlots.length === 0 ? (
                            <Card className="mt-4">
                                <CardContent className="py-8 text-center text-sm text-muted-foreground">
                                    Jadwal RPC belum diumumkan.
                                </CardContent>
                            </Card>
                        ) : (
                            <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                {event.rpcSlots.map((slot) => (
                                    <Card key={slot.id}>
                                        <CardHeader className="gap-1">
                                            <CardTitle className="text-base">
                                                {formatEventDateTime(
                                                    slot.startAt,
                                                )}
                                            </CardTitle>
                                            <CardDescription>
                                                {slot.location}
                                            </CardDescription>
                                        </CardHeader>
                                        <CardContent className="text-xs text-muted-foreground">
                                            Sisa kapasitas{' '}
                                            {slot.remainingCapacity} dari{' '}
                                            {slot.capacity} peserta
                                        </CardContent>
                                    </Card>
                                ))}
                            </div>
                        )}
                    </section>

                    <section>
                        <h2 className="text-xl font-semibold">FAQ</h2>
                        <div className="mt-4 space-y-3">
                            <FaqItem question="Apakah pendaftaran bisa diwakilkan?">
                                Bisa. Peserta dapat mengisi nama perwakilan saat
                                pendaftaran. Surat kuasa dibuat otomatis dan
                                harus dibawa saat pengambilan race pack.
                            </FaqItem>
                            <FaqItem question="Apa yang perlu dibawa saat pengambilan race pack?">
                                E-ticket dengan QR, identitas asli, dan surat
                                kuasa bila diwakilkan. Petugas akan memindai QR
                                dan mencatat serah terima.
                            </FaqItem>
                            <FaqItem question="Apakah ukuran jersey bisa diganti?">
                                Ukuran jersey dipilih saat pendaftaran dan
                                mengikuti stok yang tersedia. Hubungi
                                penyelenggara jika perlu perubahan sebelum batas
                                pendaftaran.
                            </FaqItem>
                        </div>
                    </section>

                    <section>
                        <h2 className="text-xl font-semibold">
                            Informasi event
                        </h2>
                        <Card className="mt-4">
                            <CardContent className="grid gap-4 pt-6 text-sm sm:grid-cols-2">
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        Penyelenggara
                                    </p>
                                    <p className="mt-1 font-medium">
                                        {event.organizer}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        Lokasi
                                    </p>
                                    <p className="mt-1 font-medium">
                                        {event.venue}, {event.city}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        Batas pendaftaran
                                    </p>
                                    <p className="mt-1 font-medium">
                                        {formatEventDate(
                                            event.registrationClose,
                                        )}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        Rute
                                    </p>
                                    <p className="mt-1 flex items-center gap-2 font-medium">
                                        <Route className="size-4" />
                                        {event.routeFileAvailable ? (
                                            <a
                                                href={publicRouteFile.url(
                                                    event.slug,
                                                )}
                                                className="underline"
                                            >
                                                Unduh file GPX
                                            </a>
                                        ) : (
                                            'Peta rute diumumkan menjelang hari H'
                                        )}
                                    </p>
                                </div>
                            </CardContent>
                        </Card>
                        {event.routeCoordinates.length > 1 && (
                            <RoutePreview
                                coordinates={event.routeCoordinates}
                            />
                        )}
                    </section>
                </div>

                <aside className="space-y-4">
                    <Card>
                        <CardHeader className="gap-1">
                            <CardTitle>Pendaftaran</CardTitle>
                            <CardDescription>
                                Kuota diperbarui berdasarkan pendaftaran aktif.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="flex items-center justify-between text-sm">
                                <span className="text-muted-foreground">
                                    Status
                                </span>
                                <Badge
                                    variant="outline"
                                    className={cn(
                                        eventStatusClasses[event.status.value],
                                    )}
                                >
                                    {event.status.label}
                                </Badge>
                            </div>

                            <div>
                                <div className="flex items-center justify-between text-xs text-muted-foreground">
                                    <span>Sisa kuota</span>
                                    <span>
                                        {event.remainingQuota} /{' '}
                                        {event.totalQuota}
                                    </span>
                                </div>
                                <div className="mt-2 h-2 overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full bg-primary"
                                        style={{
                                            width: `${remainingPercentage}%`,
                                        }}
                                    />
                                </div>
                            </div>

                            {isOrganizer ? (
                                <Button className="w-full" size="lg" disabled>
                                    <ShieldCheck />
                                    Akun penyelenggara tidak dapat mendaftar
                                </Button>
                            ) : canRegister && firstAvailableCategory ? (
                                <Button asChild className="w-full" size="lg">
                                    <Link
                                        href={checkoutCreate.url(event.slug, {
                                            query: {
                                                category:
                                                    firstAvailableCategory.id,
                                            },
                                        })}
                                    >
                                        <Ticket />
                                        {registrationButtonLabel(event)}
                                    </Link>
                                </Button>
                            ) : (
                                <Button className="w-full" size="lg" disabled>
                                    <Ticket />
                                    {firstAvailableCategory === undefined &&
                                    canRegister
                                        ? 'Harga belum dibuka'
                                        : registrationButtonLabel(event)}
                                </Button>
                            )}
                            <p className="text-xs text-muted-foreground">
                                Kuota ditahan 24 jam setelah order dibuat.
                                Pembayaran dilakukan melalui halaman order.
                            </p>
                        </CardContent>
                    </Card>

                    {event.resultsAvailable && (
                        <Card>
                            <CardHeader className="gap-1">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Trophy className="size-4" />
                                    Hasil lomba
                                </CardTitle>
                                <CardDescription>
                                    Lihat peringkat dan waktu finis peserta.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <Button asChild className="w-full">
                                    <Link href={publicResults(event.slug)}>
                                        Lihat hasil lomba
                                    </Link>
                                </Button>
                            </CardContent>
                        </Card>
                    )}

                    <Card>
                        <CardHeader className="gap-1">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <ShieldCheck className="size-4" />
                                Event terverifikasi
                            </CardTitle>
                            <CardDescription>
                                Diselenggarakan oleh EO terverifikasi portal.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <p className="font-medium">{event.organizer}</p>
                            <div className="flex items-start gap-2 text-muted-foreground">
                                <Users className="mt-0.5 size-4 shrink-0" />
                                <span>
                                    Setiap peserta mendapat BIB dan QR unik
                                    untuk pengambilan race pack.
                                </span>
                            </div>
                        </CardContent>
                    </Card>
                </aside>
            </div>
        </>
    );
}

function RoutePreview({
    coordinates,
}: {
    coordinates: EventDetail['routeCoordinates'];
}) {
    const latitudes = coordinates.map((point) => point.latitude);
    const longitudes = coordinates.map((point) => point.longitude);
    const minLatitude = Math.min(...latitudes);
    const maxLatitude = Math.max(...latitudes);
    const minLongitude = Math.min(...longitudes);
    const maxLongitude = Math.max(...longitudes);
    const latitudeRange = maxLatitude - minLatitude || 0.0001;
    const longitudeRange = maxLongitude - minLongitude || 0.0001;
    const points = coordinates
        .map(
            (point) =>
                `${5 + ((point.longitude - minLongitude) / longitudeRange) * 90},${95 - ((point.latitude - minLatitude) / latitudeRange) * 90}`,
        )
        .join(' ');

    return (
        <Card className="mt-4 overflow-hidden">
            <CardContent className="p-3">
                <svg
                    viewBox="0 0 100 100"
                    role="img"
                    aria-label="Pratinjau jalur GPX"
                    className="h-64 w-full rounded-md bg-muted/40"
                >
                    <polyline
                        points={points}
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        className="text-primary"
                    />
                </svg>
                <p className="mt-2 text-xs text-muted-foreground">
                    Pratinjau jalur dari file GPX.
                </p>
            </CardContent>
        </Card>
    );
}

function CategoryCard({
    category,
    eventSlug,
    canRegister,
    isOrganizer,
}: {
    category: EventCategoryDetail;
    eventSlug: string;
    canRegister: boolean;
    isOrganizer: boolean;
}) {
    const activePrice =
        category.priceTiers.find((priceTier) => priceTier.isActive)?.price ??
        category.priceTiers[0]?.price ??
        null;
    const hasActivePrice = category.priceTiers.some(
        (priceTier) => priceTier.isActive,
    );
    const canRegisterCategory =
        canRegister && category.remainingQuota > 0 && hasActivePrice;

    return (
        <Card>
            <CardHeader className="gap-2">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <CardTitle>{category.name}</CardTitle>
                        <CardDescription>
                            {category.distance} · usia min. {category.minAge}{' '}
                            tahun · cutoff {category.cutoffMinutes} menit
                        </CardDescription>
                    </div>
                    <div className="text-right">
                        <p className="font-semibold">
                            {formatEventPrice(activePrice)}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            Sisa {category.remainingQuota} / {category.quota}
                        </p>
                    </div>
                </div>
            </CardHeader>

            <CardContent className="space-y-4">
                <div className="grid gap-2 sm:grid-cols-2">
                    {category.priceTiers.map((priceTier) => (
                        <div
                            key={`${priceTier.label}-${priceTier.startsOn}`}
                            className={cn(
                                'rounded-lg border p-3 text-sm',
                                priceTier.isActive &&
                                    'border-primary bg-primary/5',
                            )}
                        >
                            <div className="flex items-center justify-between gap-3">
                                <span className="font-medium">
                                    {priceTier.labelText}
                                </span>
                                <span className="font-semibold">
                                    {formatEventPrice(priceTier.price)}
                                </span>
                            </div>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {formatEventDate(priceTier.startsOn)} –{' '}
                                {formatEventDate(priceTier.endsOn)}
                            </p>
                            <p
                                className={cn(
                                    'mt-1 text-xs font-medium',
                                    priceTier.isActive
                                        ? 'text-primary'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {priceTier.isActive
                                    ? 'Berlaku sekarang'
                                    : priceTier.isUpcoming
                                      ? `Mulai ${formatEventDate(priceTier.startsOn)}`
                                      : priceTier.isEnded
                                        ? 'Sudah berakhir'
                                        : 'Belum aktif'}
                            </p>
                        </div>
                    ))}
                </div>

                <div>
                    <p className="text-sm font-medium">Isi race pack</p>
                    <div className="mt-2 flex flex-wrap gap-2">
                        {category.racepackItems.map((item) => (
                            <Badge key={item} variant="secondary">
                                {item}
                            </Badge>
                        ))}
                    </div>
                </div>

                <div className="flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-xs text-muted-foreground">
                        {category.remainingQuota > 0
                            ? `${category.remainingQuota} slot tersisa`
                            : 'Kuota kategori penuh'}
                    </p>
                    {canRegisterCategory ? (
                        <Button asChild>
                            <Link
                                href={checkoutCreate.url(eventSlug, {
                                    query: { category: category.id },
                                })}
                            >
                                <Ticket />
                                Daftar kategori ini
                            </Link>
                        </Button>
                    ) : (
                        <Button disabled>
                            <Ticket />
                            {!hasActivePrice
                                ? 'Harga belum dibuka'
                                : isOrganizer
                                  ? 'Penyelenggara tidak dapat mendaftar'
                                  : canRegister
                                    ? 'Kuota penuh'
                                    : 'Pendaftaran tidak tersedia'}
                        </Button>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

function FaqItem({
    question,
    children,
}: {
    question: string;
    children: ReactNode;
}) {
    return (
        <details className="group rounded-lg border p-4">
            <summary className="cursor-pointer list-none font-medium marker:hidden">
                <span className="flex items-center justify-between gap-3">
                    {question}
                    <span className="text-muted-foreground transition-transform group-open:rotate-45">
                        +
                    </span>
                </span>
            </summary>
            <p className="mt-3 text-sm text-muted-foreground">{children}</p>
        </details>
    );
}

function registrationButtonLabel(event: EventDetail): string {
    switch (event.status.value) {
        case 'coming_soon':
            return 'Belum dibuka';
        case 'sold_out':
            return 'Kuota penuh';
        case 'closed':
            return 'Pendaftaran ditutup';
        case 'finished':
            return 'Event selesai';
        default:
            return 'Daftar sekarang';
    }
}
