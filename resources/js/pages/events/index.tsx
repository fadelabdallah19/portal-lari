import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarDays,
    MapPin,
    Search,
    SlidersHorizontal,
    Users,
    X,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    eventStatusClasses,
    formatEventDate,
    formatEventPrice,
    paginationLabel,
    quotaPercentage,
} from '@/lib/events';
import { cn } from '@/lib/utils';
import { index as eventsIndex, show as eventShow } from '@/routes/events';
import type {
    DistanceOption,
    EventCard,
    EventFilters,
    Paginated,
    PaginationLink,
} from '@/types';

type Props = {
    events: Paginated<EventCard>;
    cities: string[];
    distances: DistanceOption[];
    filters: EventFilters;
};

export default function EventsIndex({
    events,
    cities,
    distances,
    filters: initialFilters,
}: Props) {
    const [filters, setFilters] = useState<EventFilters>({
        q: initialFilters.q ?? '',
        city: initialFilters.city || 'all',
        month: initialFilters.month ?? '',
        distance: initialFilters.distance || 'all',
    });

    const hasActiveFilters =
        filters.q !== '' ||
        filters.city !== 'all' ||
        filters.month !== '' ||
        filters.distance !== 'all';

    function applyFilters(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        router.get(
            eventsIndex.url(),
            {
                q: filters.q || undefined,
                city: filters.city === 'all' ? undefined : filters.city,
                month: filters.month || undefined,
                distance:
                    filters.distance === 'all' ? undefined : filters.distance,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function resetFilters() {
        setFilters({
            q: '',
            city: 'all',
            month: '',
            distance: 'all',
        });

        router.get(
            eventsIndex.url(),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    return (
        <>
            <Head title="Direktori Event Lari" />

            <section className="border-b bg-muted/30">
                <div className="mx-auto w-full max-w-6xl px-4 py-12 sm:px-6 lg:py-16">
                    <p className="text-sm font-medium text-primary">
                        Portal Event Lari
                    </p>
                    <h1 className="mt-2 max-w-3xl text-3xl font-bold tracking-tight sm:text-4xl">
                        Temukan event lari berikutnya, dari 5K sampai full
                        marathon.
                    </h1>
                    <p className="mt-4 max-w-2xl text-muted-foreground">
                        Bandingkan jadwal, kota, kategori, harga, dan sisa kuota
                        dari penyelenggara terverifikasi.
                    </p>
                </div>
            </section>

            <div className="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:py-10">
                <Card>
                    <CardContent className="pt-6">
                        <form
                            onSubmit={applyFilters}
                            className="grid gap-3 md:grid-cols-2 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]"
                        >
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    value={filters.q}
                                    onChange={(event) =>
                                        setFilters((current) => ({
                                            ...current,
                                            q: event.target.value,
                                        }))
                                    }
                                    placeholder="Cari nama event atau penyelenggara"
                                    className="pl-9"
                                    aria-label="Cari event"
                                />
                            </div>

                            <Select
                                value={filters.city}
                                onValueChange={(value) =>
                                    setFilters((current) => ({
                                        ...current,
                                        city: value,
                                    }))
                                }
                            >
                                <SelectTrigger
                                    className="w-full"
                                    aria-label="Filter kota"
                                >
                                    <SelectValue placeholder="Semua kota" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        Semua kota
                                    </SelectItem>
                                    {cities.map((city) => (
                                        <SelectItem key={city} value={city}>
                                            {city}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <Input
                                type="month"
                                value={filters.month}
                                onChange={(event) =>
                                    setFilters((current) => ({
                                        ...current,
                                        month: event.target.value,
                                    }))
                                }
                                aria-label="Filter bulan"
                            />

                            <Select
                                value={filters.distance}
                                onValueChange={(value) =>
                                    setFilters((current) => ({
                                        ...current,
                                        distance: value,
                                    }))
                                }
                            >
                                <SelectTrigger
                                    className="w-full"
                                    aria-label="Filter jarak"
                                >
                                    <SelectValue placeholder="Semua jarak" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        Semua jarak
                                    </SelectItem>
                                    {distances.map((distance) => (
                                        <SelectItem
                                            key={distance.code}
                                            value={distance.code}
                                        >
                                            {distance.code} ·{' '}
                                            {Number(distance.km)} km
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <div className="flex gap-2">
                                <Button type="submit" className="flex-1">
                                    <SlidersHorizontal />
                                    Terapkan
                                </Button>
                                {hasActiveFilters && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        onClick={resetFilters}
                                        aria-label="Reset filter"
                                    >
                                        <X />
                                    </Button>
                                )}
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <div className="mt-8 flex flex-wrap items-baseline justify-between gap-2">
                    <p className="text-sm text-muted-foreground">
                        Menampilkan{' '}
                        <span className="font-medium text-foreground">
                            {events.total}
                        </span>{' '}
                        event
                    </p>
                    {hasActiveFilters && (
                        <p className="text-sm text-muted-foreground">
                            Filter aktif
                        </p>
                    )}
                </div>

                {events.data.length === 0 ? (
                    <Card className="mt-4">
                        <CardContent className="flex flex-col items-center justify-center gap-3 py-16 text-center">
                            <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                                <Search className="size-5 text-muted-foreground" />
                            </div>
                            <div>
                                <p className="font-medium">
                                    Tidak ada event yang cocok
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Coba ubah kata kunci atau filter yang
                                    dipilih.
                                </p>
                            </div>
                            <Button
                                variant="outline"
                                onClick={resetFilters}
                                type="button"
                            >
                                Reset filter
                            </Button>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="mt-4 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {events.data.map((event) => (
                            <EventCardItem key={event.id} event={event} />
                        ))}
                    </div>
                )}

                <Pagination links={events.links} />
            </div>
        </>
    );
}

function EventCardItem({ event }: { event: EventCard }) {
    const remainingPercentage = quotaPercentage(
        event.remainingQuota,
        event.totalQuota,
    );

    return (
        <Card className="flex h-full flex-col overflow-hidden transition-shadow hover:shadow-md">
            <CardHeader className="gap-3">
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <p className="truncate text-xs font-medium text-muted-foreground">
                            {event.organizer}
                        </p>
                        <h2 className="mt-1 text-lg leading-tight font-semibold">
                            <Link
                                href={eventShow(event.slug)}
                                className="hover:underline"
                            >
                                {event.name}
                            </Link>
                        </h2>
                    </div>
                    <Badge
                        variant="outline"
                        className={cn(
                            'shrink-0',
                            eventStatusClasses[event.status.value],
                        )}
                    >
                        {event.status.label}
                    </Badge>
                </div>
            </CardHeader>

            <CardContent className="flex-1 space-y-4">
                <div className="space-y-2 text-sm text-muted-foreground">
                    <p className="flex items-center gap-2">
                        <CalendarDays className="size-4 shrink-0" />
                        {formatEventDate(event.startAt)}
                    </p>
                    <p className="flex items-start gap-2">
                        <MapPin className="mt-0.5 size-4 shrink-0" />
                        <span>
                            {event.venue}, {event.city}
                        </span>
                    </p>
                    <p className="flex items-center gap-2">
                        <Users className="size-4 shrink-0" />
                        {event.categories
                            .map((category) => category.distance)
                            .join(' · ')}
                    </p>
                </div>

                <div>
                    <div className="flex items-center justify-between text-xs text-muted-foreground">
                        <span>Sisa kuota</span>
                        <span>
                            {event.remainingQuota} / {event.totalQuota}
                        </span>
                    </div>
                    <div className="mt-2 h-2 overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full bg-primary transition-[width]"
                            style={{ width: `${remainingPercentage}%` }}
                        />
                    </div>
                </div>
            </CardContent>

            <CardFooter className="justify-between border-t pt-4">
                <div>
                    <p className="text-xs text-muted-foreground">Mulai dari</p>
                    <p className="font-semibold">
                        {formatEventPrice(event.startingPrice)}
                    </p>
                </div>
                <Button asChild variant="outline">
                    <Link href={eventShow(event.slug)}>Lihat detail</Link>
                </Button>
            </CardFooter>
        </Card>
    );
}

function Pagination({ links }: { links: PaginationLink[] }) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman"
            className="mt-8 flex flex-wrap items-center justify-center gap-1"
        >
            {links.map((link, index) =>
                link.url ? (
                    <Button
                        key={`${link.label}-${index}`}
                        asChild
                        variant={link.active ? 'default' : 'outline'}
                        size="sm"
                    >
                        <Link href={link.url} preserveScroll>
                            {paginationLabel(link.label)}
                        </Link>
                    </Button>
                ) : (
                    <span
                        key={`${link.label}-${index}`}
                        className="inline-flex h-8 items-center rounded-md border border-transparent px-3 text-sm text-muted-foreground"
                    >
                        {paginationLabel(link.label)}
                    </span>
                ),
            )}
        </nav>
    );
}
