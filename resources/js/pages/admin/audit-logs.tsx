import { Head, Link, router } from '@inertiajs/react';
import { History, Search } from 'lucide-react';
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
import { formatEventDateTime, paginationLabel } from '@/lib/events';
import { index as auditLogsIndex } from '@/routes/admin/audit-logs';
import type { AdminAuditLog, Paginated } from '@/types';

type Props = {
    logs: Paginated<AdminAuditLog>;
    filters: {
        action: string;
        search: string;
    };
    actions: string[];
};

export default function AdminAuditLogs({ logs, filters, actions }: Props) {
    function search(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const form = new FormData(event.currentTarget);
        const search = form.get('search');
        const searchValue = typeof search === 'string' ? search : '';

        router.get(
            auditLogsIndex.url(),
            {
                ...(searchValue === '' ? {} : { search: searchValue }),
                ...(filters.action === '' ? {} : { action: filters.action }),
            },
            { preserveState: true, replace: true },
        );
    }

    function filterAction(action: string) {
        router.get(
            auditLogsIndex.url(),
            {
                ...(filters.search === '' ? {} : { search: filters.search }),
                ...(action === '' ? {} : { action }),
            },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Log Audit" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Log audit
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Riwayat tindakan penting pada portal, termasuk review,
                        pembayaran, dan serah terima race pack.
                    </p>
                </div>

                <form onSubmit={search} className="flex flex-wrap gap-2">
                    <div className="relative min-w-56 flex-1">
                        <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                        <Input
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Cari aksi, pengguna, atau IP..."
                            className="pl-9"
                        />
                    </div>
                    <select
                        aria-label="Filter aksi"
                        value={filters.action}
                        onChange={(event) => filterAction(event.target.value)}
                        className="select-input w-full max-w-64 sm:w-auto"
                    >
                        <option value="">Semua aksi</option>
                        {actions.map((action) => (
                            <option key={action} value={action}>
                                {action}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                </form>

                {logs.data.length === 0 ? (
                    <Card>
                        <CardContent className="py-12 text-center text-sm text-muted-foreground">
                            Tidak ada audit log yang cocok.
                        </CardContent>
                    </Card>
                ) : (
                    <div className="space-y-3">
                        {logs.data.map((log) => (
                            <Card key={log.id}>
                                <CardHeader className="gap-2">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <CardTitle className="flex items-center gap-2 text-base">
                                                <History className="size-4" />
                                                {log.action}
                                            </CardTitle>
                                            <CardDescription>
                                                {log.user ?? 'Sistem'}
                                                {log.email
                                                    ? ` · ${log.email}`
                                                    : ''}
                                            </CardDescription>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            {log.subjectType && (
                                                <Badge variant="outline">
                                                    {log.subjectType}
                                                    {log.subjectId
                                                        ? ` #${log.subjectId}`
                                                        : ''}
                                                </Badge>
                                            )}
                                            <span className="text-xs text-muted-foreground">
                                                {log.createdAt
                                                    ? formatEventDateTime(
                                                          log.createdAt,
                                                      )
                                                    : '-'}
                                            </span>
                                        </div>
                                    </div>
                                </CardHeader>
                                {(log.meta || log.ipAddress) && (
                                    <CardContent className="space-y-2 text-sm">
                                        {log.ipAddress && (
                                            <p className="text-muted-foreground">
                                                IP: {log.ipAddress}
                                            </p>
                                        )}
                                        {log.meta && (
                                            <pre className="overflow-x-auto rounded-md bg-muted/50 p-3 text-xs">
                                                {JSON.stringify(
                                                    log.meta,
                                                    null,
                                                    2,
                                                )}
                                            </pre>
                                        )}
                                    </CardContent>
                                )}
                            </Card>
                        ))}
                    </div>
                )}

                <Pagination links={logs.links} total={logs.total} />
            </div>
        </>
    );
}

function Pagination({
    links,
    total,
}: {
    links: Paginated<AdminAuditLog>['links'];
    total: number;
}) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p className="text-muted-foreground">{total} entri</p>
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
