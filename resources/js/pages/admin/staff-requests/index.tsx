import { Head, Link, router, useForm } from '@inertiajs/react';
import { Check, UserPlus, X } from 'lucide-react';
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
import { formatEventDateTime, paginationLabel } from '@/lib/events';
import {
    approve,
    index as staffRequestsIndex,
    reject,
} from '@/routes/admin/staff-requests';
import type { AdminStaffRequest, Paginated } from '@/types';

type Props = {
    requests: Paginated<AdminStaffRequest>;
    filters: {
        status: string;
    };
    statuses: string[];
};

const statusLabels: Record<string, string> = {
    pending: 'Menunggu review',
    approved: 'Disetujui',
    rejected: 'Ditolak',
};

const filterLabels: Record<string, string> = {
    pending: 'Menunggu review',
    approved: 'Disetujui',
    rejected: 'Ditolak',
    all: 'Semua pengajuan',
};

export default function AdminStaffRequests({
    requests,
    filters,
    statuses,
}: Props) {
    function filterStatus(status: string) {
        router.get(
            staffRequestsIndex.url(),
            status === 'pending' ? {} : { status },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Pengajuan Petugas RPC" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 sm:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Pengajuan Petugas RPC
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Setujui pengajuan dari EO. Jika email belum punya
                            akun, sistem akan membuat akun Petugas RPC dan
                            mengirim tautan pengaturan kata sandi.
                        </p>
                    </div>
                    <select
                        aria-label="Filter status pengajuan"
                        value={filters.status}
                        onChange={(event) => filterStatus(event.target.value)}
                        className="select-input"
                    >
                        {statuses.map((status) => (
                            <option key={status} value={status}>
                                {filterLabels[status] ?? status}
                            </option>
                        ))}
                        <option value="all">Semua pengajuan</option>
                    </select>
                </div>

                <div className="space-y-3">
                    {requests.data.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-muted-foreground">
                                Tidak ada pengajuan petugas RPC.
                            </CardContent>
                        </Card>
                    ) : (
                        requests.data.map((staffRequest) => (
                            <StaffRequestRow
                                key={staffRequest.id}
                                staffRequest={staffRequest}
                            />
                        ))
                    )}
                </div>

                <Pagination links={requests.links} total={requests.total} />
            </div>
        </>
    );
}

function StaffRequestRow({
    staffRequest,
}: {
    staffRequest: AdminStaffRequest;
}) {
    const form = useForm({ review_note: '' });

    function approveRequest() {
        router.patch(
            approve.url(staffRequest.id),
            {},
            { preserveScroll: true },
        );
    }

    function rejectRequest() {
        form.patch(reject.url(staffRequest.id), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <Card>
            <CardHeader className="gap-2">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <UserPlus className="size-4" />
                            {staffRequest.name}
                        </CardTitle>
                        <CardDescription>
                            {staffRequest.email} · {staffRequest.desk}
                        </CardDescription>
                    </div>
                    <Badge
                        variant={
                            staffRequest.status === 'approved'
                                ? 'default'
                                : staffRequest.status === 'rejected'
                                  ? 'destructive'
                                  : 'outline'
                        }
                    >
                        {statusLabels[staffRequest.status] ??
                            staffRequest.status}
                    </Badge>
                </div>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                <div className="flex flex-wrap gap-x-5 gap-y-1 text-muted-foreground">
                    <span>Event: {staffRequest.event}</span>
                    <span>
                        Diajukan oleh: {staffRequest.requester} (
                        {staffRequest.requesterEmail})
                    </span>
                    {staffRequest.createdAt && (
                        <span>
                            Diajukan{' '}
                            {formatEventDateTime(staffRequest.createdAt)}
                        </span>
                    )}
                </div>

                {staffRequest.reviewNote && (
                    <p className="rounded-md border bg-muted/30 p-3 text-muted-foreground">
                        Catatan review: {staffRequest.reviewNote}
                    </p>
                )}

                {staffRequest.reviewer && staffRequest.reviewedAt && (
                    <p className="text-xs text-muted-foreground">
                        Direview oleh {staffRequest.reviewer} pada{' '}
                        {formatEventDateTime(staffRequest.reviewedAt)}
                    </p>
                )}

                {staffRequest.status === 'pending' && (
                    <div className="space-y-2">
                        <Input
                            value={form.data.review_note}
                            onChange={(event) =>
                                form.setData('review_note', event.target.value)
                            }
                            placeholder="Catatan penolakan (wajib jika menolak)"
                        />
                        {form.errors.review_note && (
                            <p className="text-sm text-destructive">
                                {form.errors.review_note}
                            </p>
                        )}
                        <div className="flex flex-wrap gap-2">
                            <Button size="sm" onClick={approveRequest}>
                                <Check />
                                Setujui
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                className="text-destructive hover:text-destructive"
                                onClick={rejectRequest}
                                disabled={form.processing}
                            >
                                <X />
                                Tolak
                            </Button>
                        </div>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function Pagination({
    links,
    total,
}: {
    links: Paginated<AdminStaffRequest>['links'];
    total: number;
}) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p className="text-muted-foreground">{total} pengajuan</p>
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
