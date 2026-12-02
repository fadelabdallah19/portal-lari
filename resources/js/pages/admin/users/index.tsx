import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Save, Search } from 'lucide-react';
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
import { paginationLabel } from '@/lib/events';
import {
    index as usersIndex,
    update as updateUser,
} from '@/routes/admin/users';
import type { AdminUser, Auth, Paginated } from '@/types';

type Props = {
    users: Paginated<AdminUser>;
    filters: {
        search: string;
        role: string;
    };
};

const roleLabels: Record<string, string> = {
    runner: 'Runner',
    organizer: 'Organizer',
    staff: 'Petugas RPC',
    admin: 'Admin',
};

const roleFilterLabels: Record<string, string> = {
    internal: 'Akun internal',
    runner: 'Runner',
    organizer: 'Organizer',
    staff: 'Petugas RPC',
    admin: 'Admin',
    all: 'Semua akun',
};

const organizerStatusLabels: Record<string, string> = {
    pending: 'Organizer menunggu verifikasi',
    verified: 'Organizer terverifikasi',
    revision: 'Organizer perlu revisi',
};

export default function AdminUsers({ users, filters }: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;

    function search(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const form = new FormData(event.currentTarget);
        const search = form.get('search');
        const searchValue = typeof search === 'string' ? search : '';

        router.get(
            usersIndex.url(),
            {
                ...(searchValue === '' ? {} : { search: searchValue }),
                ...(filters.role === 'internal' ? {} : { role: filters.role }),
            },
            { preserveState: true, replace: true },
        );
    }

    function changeRole(role: string) {
        router.get(
            usersIndex.url(),
            {
                ...(filters.search === '' ? {} : { search: filters.search }),
                ...(role === 'internal' ? {} : { role }),
            },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Pengguna" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 sm:p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Pengguna
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Atur role akun internal. Gunakan filter Runner untuk
                        mencari akun runner yang akan dipromosikan menjadi
                        Petugas RPC atau Admin.
                    </p>
                </div>

                <form onSubmit={search} className="flex flex-wrap gap-2">
                    <div className="relative min-w-56 flex-1">
                        <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                        <Input
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Cari nama atau email..."
                            className="pl-9"
                        />
                    </div>
                    <select
                        aria-label="Filter role"
                        value={filters.role}
                        onChange={(event) => changeRole(event.target.value)}
                        className="flex h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm"
                    >
                        {Object.entries(roleFilterLabels).map(
                            ([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ),
                        )}
                    </select>
                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                </form>

                <div className="space-y-3">
                    {users.data.length === 0 ? (
                        <Card>
                            <CardContent className="py-12 text-center text-sm text-muted-foreground">
                                Tidak ada pengguna yang cocok.
                            </CardContent>
                        </Card>
                    ) : (
                        users.data.map((user) => (
                            <UserRow
                                key={user.id}
                                user={user}
                                isCurrentUser={user.id === auth.user.id}
                            />
                        ))
                    )}
                </div>

                <Pagination links={users.links} total={users.total} />
            </div>
        </>
    );
}

function UserRow({
    user,
    isCurrentUser,
}: {
    user: AdminUser;
    isCurrentUser: boolean;
}) {
    const form = useForm({ role: user.role });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.patch(updateUser.url(user.id), { preserveScroll: true });
    }

    return (
        <Card>
            <CardHeader className="gap-2">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <CardTitle className="text-base">{user.name}</CardTitle>
                        <CardDescription>{user.email}</CardDescription>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge variant="outline">
                            {roleLabels[user.role] ?? user.role}
                        </Badge>
                        {user.organizerStatus && (
                            <Badge variant="secondary">
                                {organizerStatusLabels[user.organizerStatus] ??
                                    user.organizerStatus}
                            </Badge>
                        )}
                    </div>
                </div>
            </CardHeader>
            <CardContent>
                <form
                    onSubmit={submit}
                    className="flex flex-wrap items-end gap-2"
                >
                    <div className="grid min-w-44 flex-1 gap-2">
                        <label
                            htmlFor={`role-${user.id}`}
                            className="text-sm font-medium"
                        >
                            Role
                        </label>
                        <select
                            id={`role-${user.id}`}
                            value={form.data.role}
                            onChange={(event) =>
                                form.setData('role', event.target.value)
                            }
                            disabled={isCurrentUser}
                            className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm disabled:opacity-50"
                        >
                            {user.role === 'organizer' && (
                                <option value="organizer">
                                    Organizer (lewat pengajuan)
                                </option>
                            )}
                            <option value="runner">Runner</option>
                            <option value="staff">Petugas RPC</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <Button
                        type="submit"
                        size="sm"
                        disabled={
                            form.processing ||
                            isCurrentUser ||
                            form.data.role === user.role
                        }
                    >
                        <Save />
                        Simpan
                    </Button>
                </form>
                {isCurrentUser && (
                    <p className="mt-2 text-xs text-muted-foreground">
                        Kamu tidak bisa mengubah role akun sendiri.
                    </p>
                )}
                {form.errors.role && (
                    <p className="mt-2 text-sm text-destructive">
                        {form.errors.role}
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

function Pagination({
    links,
    total,
}: {
    links: Paginated<AdminUser>['links'];
    total: number;
}) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p className="text-muted-foreground">{total} pengguna</p>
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
