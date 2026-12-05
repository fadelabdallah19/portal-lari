import { Head, Link, router } from '@inertiajs/react';
import { Check, ExternalLink, RotateCcw, X } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { paginationLabel } from '@/lib/events';
import { update } from '@/routes/admin/organizers';
import type { AdminOrganizer, Paginated } from '@/types';

type Props = {
    organizers: Paginated<AdminOrganizer>;
};

const statusLabels: Record<string, string> = {
    pending: 'Menunggu',
    verified: 'Terverifikasi',
    revision: 'Perlu revisi',
    rejected: 'Ditolak',
};

export default function AdminOrganizers({ organizers }: Props) {
    function review(
        organizer: AdminOrganizer,
        status: 'verified' | 'revision' | 'pending' | 'rejected',
    ) {
        const reviewNote =
            status === 'revision'
                ? (window.prompt('Catatan revisi untuk penyelenggara:') ?? '')
                : status === 'rejected'
                  ? (window.prompt('Alasan penolakan penyelenggara:') ?? '')
                  : '';

        router.patch(
            update.url(organizer.id),
            { status, review_note: reviewNote },
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Penyelenggara" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 sm:p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Verifikasi penyelenggara
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Hanya penyelenggara terverifikasi yang dapat tampil di
                        direktori publik.
                    </p>
                </div>

                <div className="space-y-3">
                    {organizers.data.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-muted-foreground">
                                Belum ada penyelenggara.
                            </CardContent>
                        </Card>
                    ) : (
                        organizers.data.map((organizer) => (
                            <Card key={organizer.id}>
                                <CardHeader className="gap-2">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <CardTitle className="text-base">
                                                {organizer.name}
                                            </CardTitle>
                                            <CardDescription>
                                                {organizer.user} ·{' '}
                                                {organizer.email} ·{' '}
                                                {organizer.eventsCount} event
                                            </CardDescription>
                                        </div>
                                        <Badge
                                            variant={
                                                organizer.status === 'verified'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                        >
                                            {statusLabels[organizer.status] ??
                                                organizer.status}
                                        </Badge>
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    {organizer.reviewNote && (
                                        <p className="rounded-md border bg-muted/30 p-3 text-sm text-muted-foreground">
                                            Catatan: {organizer.reviewNote}
                                        </p>
                                    )}
                                    {organizer.documents.length > 0 && (
                                        <div className="space-y-1 text-sm">
                                            <p className="font-medium">
                                                Dokumen pendukung
                                            </p>
                                            {organizer.documents.map(
                                                (document) => (
                                                    <a
                                                        key={`${document.label}-${document.url}`}
                                                        href={document.url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="flex items-center gap-1.5 text-primary underline-offset-4 hover:underline"
                                                    >
                                                        <ExternalLink className="size-3.5" />
                                                        {document.label}
                                                    </a>
                                                ),
                                            )}
                                        </div>
                                    )}
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                review(organizer, 'verified')
                                            }
                                        >
                                            <Check />
                                            Verifikasi
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                review(organizer, 'revision')
                                            }
                                        >
                                            <RotateCcw />
                                            Minta revisi
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            className="text-destructive hover:text-destructive"
                                            onClick={() =>
                                                review(organizer, 'rejected')
                                            }
                                        >
                                            <X />
                                            Tolak
                                        </Button>
                                        {organizer.status !== 'pending' && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    review(organizer, 'pending')
                                                }
                                            >
                                                <X />
                                                Kembalikan ke pending
                                            </Button>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>

                <Pagination links={organizers.links} total={organizers.total} />
            </div>
        </>
    );
}

function Pagination({
    links,
    total,
}: {
    links: Paginated<AdminOrganizer>['links'];
    total: number;
}) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p className="text-muted-foreground">{total} penyelenggara</p>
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
