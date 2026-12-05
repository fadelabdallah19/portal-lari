import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, CalendarDays, MapPin, Trophy } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatEventDate, formatFinishTime } from '@/lib/events';
import { show as eventShow } from '@/routes/events';
import type { EventResultCategory } from '@/types';

type Props = {
    event: {
        slug: string;
        name: string;
        startAt: string;
        venue: string;
        city: string;
        organizer: string;
        categories: EventResultCategory[];
    };
};

export default function EventResults({ event }: Props) {
    return (
        <>
            <Head title={`Hasil ${event.name}`} />

            <section className="border-b bg-muted/30">
                <div className="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6">
                    <Link
                        href={eventShow(event.slug)}
                        className="inline-flex items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Kembali ke detail event
                    </Link>

                    <div className="mt-5 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <Badge variant="outline">
                                <Trophy className="mr-1 size-3.5" />
                                Hasil lomba
                            </Badge>
                            <h1 className="mt-3 text-3xl font-bold tracking-tight">
                                {event.name}
                            </h1>
                            <p className="mt-2 text-sm text-muted-foreground">
                                oleh {event.organizer}
                            </p>
                            <div className="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-muted-foreground">
                                <span className="inline-flex items-center gap-2">
                                    <CalendarDays className="size-4" />
                                    {formatEventDate(event.startAt)}
                                </span>
                                <span className="inline-flex items-center gap-2">
                                    <MapPin className="size-4" />
                                    {event.venue}, {event.city}
                                </span>
                            </div>
                        </div>
                        <Button asChild variant="outline">
                            <Link href={eventShow(event.slug)}>
                                Detail event
                            </Link>
                        </Button>
                    </div>
                </div>
            </section>

            <div className="mx-auto w-full max-w-5xl space-y-6 px-4 py-8 sm:px-6">
                {event.categories.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-muted-foreground">
                            Hasil lomba belum dipublikasikan.
                        </CardContent>
                    </Card>
                ) : (
                    event.categories.map((category) => (
                        <Card key={category.id}>
                            <CardHeader>
                                <CardTitle>{category.name}</CardTitle>
                                <CardDescription>
                                    {category.distance} ·{' '}
                                    {category.results.length} peserta memiliki
                                    waktu finis
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div className="overflow-x-auto">
                                    <table className="w-full min-w-[30rem] text-sm">
                                        <thead>
                                            <tr className="border-b text-left text-xs text-muted-foreground">
                                                <th className="pr-4 pb-2 font-medium">
                                                    Peringkat
                                                </th>
                                                <th className="pr-4 pb-2 font-medium">
                                                    BIB
                                                </th>
                                                <th className="pr-4 pb-2 font-medium">
                                                    Nama
                                                </th>
                                                <th className="pb-2 text-right font-medium">
                                                    Waktu
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {category.results.map((result) => (
                                                <tr
                                                    key={result.id}
                                                    className="border-b last:border-0"
                                                >
                                                    <td className="py-2.5 pr-4">
                                                        <span className="inline-flex size-7 items-center justify-center rounded-full bg-muted text-xs font-semibold">
                                                            {result.rank ?? '-'}
                                                        </span>
                                                    </td>
                                                    <td className="py-2.5 pr-4 font-mono">
                                                        {result.bib ?? '-'}
                                                    </td>
                                                    <td className="py-2.5 pr-4 font-medium">
                                                        {result.name}
                                                    </td>
                                                    <td className="py-2.5 text-right font-mono">
                                                        {formatFinishTime(
                                                            result.finishTimeSeconds,
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </>
    );
}
