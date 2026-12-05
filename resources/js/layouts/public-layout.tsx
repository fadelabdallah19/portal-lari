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
            <div className="h-1 bg-linear-to-r from-primary via-chart-4 to-chart-2" />

            <header className="sticky top-0 z-40 border-b border-border/60 bg-background/80 backdrop-blur-xl">
                <div className="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-3 px-4 sm:px-6">
                    <Link
                        href={eventsIndex()}
                        className="group flex min-w-0 items-center gap-2.5 font-semibold"
                    >
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-primary to-chart-4 text-primary-foreground shadow-lg ring-1 shadow-primary/20 ring-white/20 transition-transform duration-300 group-hover:-rotate-6">
                            <AppLogoIcon className="size-6" />
                        </span>
                        <span className="flex min-w-0 flex-col">
                            <span className="truncate text-sm leading-tight font-extrabold tracking-tight">
                                {name}
                            </span>
                            <span className="hidden text-[10px] font-semibold tracking-[0.18em] text-muted-foreground uppercase sm:block">
                                Run together
                            </span>
                        </span>
                    </Link>

                    <nav className="flex items-center gap-1 rounded-full border border-border/60 bg-card/70 p-1 shadow-sm sm:gap-2">
                        <Button
                            variant="ghost"
                            className="rounded-full"
                            asChild
                        >
                            <Link href={eventsIndex()}>
                                <CalendarDays />
                                <span className="hidden sm:inline">Event</span>
                            </Link>
                        </Button>

                        {auth.user ? (
                            <>
                                <Button
                                    variant="ghost"
                                    className="rounded-full"
                                    asChild
                                >
                                    <Link href={ticketsIndex()}>
                                        <Ticket />
                                        <span className="hidden sm:inline">
                                            Tiket Saya
                                        </span>
                                    </Link>
                                </Button>
                                <Button className="rounded-full" asChild>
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
                                <Button
                                    variant="ghost"
                                    className="rounded-full"
                                    asChild
                                >
                                    <Link href={login()}>
                                        <LogIn />
                                        <span className="hidden sm:inline">
                                            Masuk
                                        </span>
                                    </Link>
                                </Button>
                                <Button className="rounded-full" asChild>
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

            <footer className="border-t border-border/60 bg-card/40">
                <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-10 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex items-start gap-3">
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-primary to-chart-4 text-primary-foreground shadow-lg shadow-primary/20">
                            <AppLogoIcon className="size-6" />
                        </span>
                        <div>
                            <p className="font-extrabold tracking-tight">
                                {name}
                            </p>
                            <p className="mt-1 max-w-md text-sm text-muted-foreground">
                                Direktori event lari terverifikasi untuk pelari,
                                penyelenggara, dan petugas RPC.
                            </p>
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-x-5 gap-y-2 text-sm font-medium text-muted-foreground">
                        <Link
                            href={eventsIndex()}
                            className="transition-colors hover:text-foreground"
                        >
                            Event
                        </Link>
                        <Link
                            href={ticketsIndex()}
                            className="transition-colors hover:text-foreground"
                        >
                            Tiket Saya
                        </Link>
                        <span className="text-muted-foreground/60">
                            © {new Date().getFullYear()} {name}
                        </span>
                    </div>
                </div>
            </footer>
        </div>
    );
}
