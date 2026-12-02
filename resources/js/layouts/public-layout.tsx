import { Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    LayoutDashboard,
    LogIn,
    Ticket,
    UserPlus,
} from 'lucide-react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboardUrlFor } from '@/lib/navigation';
import { login, register } from '@/routes';
import { index as eventsIndex } from '@/routes/events';
import { index as ticketsIndex } from '@/routes/tickets';

export default function PublicLayout({ children }: { children: ReactNode }) {
    const { auth, currentTeam, name } = usePage().props;
    const dashboardUrl = dashboardUrlFor(auth.user?.role, currentTeam?.slug);

    return (
        <div className="flex min-h-svh flex-col bg-background text-foreground">
            <header className="sticky top-0 z-40 border-b bg-background/90 backdrop-blur">
                <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
                    <Link
                        href={eventsIndex()}
                        className="flex min-w-0 items-center gap-2 font-semibold"
                    >
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                            <AppLogoIcon className="size-5 fill-current" />
                        </span>
                        <span className="truncate">{name}</span>
                    </Link>

                    <nav className="flex items-center gap-1 sm:gap-2">
                        <Button variant="ghost" asChild>
                            <Link href={eventsIndex()}>
                                <CalendarDays />
                                <span className="hidden sm:inline">Event</span>
                            </Link>
                        </Button>

                        {auth.user ? (
                            <>
                                <Button variant="ghost" asChild>
                                    <Link href={ticketsIndex()}>
                                        <Ticket />
                                        <span className="hidden sm:inline">
                                            Tiket Saya
                                        </span>
                                    </Link>
                                </Button>
                                <Button asChild>
                                    <Link href={dashboardUrl}>
                                        <LayoutDashboard />
                                        <span className="hidden sm:inline">
                                            Dashboard
                                        </span>
                                    </Link>
                                </Button>
                            </>
                        ) : (
                            <>
                                <Button variant="ghost" asChild>
                                    <Link href={login()}>
                                        <LogIn />
                                        <span className="hidden sm:inline">
                                            Masuk
                                        </span>
                                    </Link>
                                </Button>
                                <Button asChild>
                                    <Link href={register()}>
                                        <UserPlus />
                                        <span className="hidden sm:inline">
                                            Daftar
                                        </span>
                                    </Link>
                                </Button>
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main className="flex-1">{children}</main>

            <footer className="border-t">
                <div className="mx-auto flex w-full max-w-6xl flex-col gap-2 px-4 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p>{name} — direktori event lari terverifikasi.</p>
                    <p>
                        Dibangun untuk pelari, penyelenggara, dan petugas RPC.
                    </p>
                </div>
            </footer>
        </div>
    );
}
