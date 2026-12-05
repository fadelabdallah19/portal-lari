import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-background p-6 md:p-10">
            <div className="pointer-events-none absolute -top-40 -left-32 size-[28rem] rounded-full bg-primary/15 blur-3xl" />
            <div className="pointer-events-none absolute -right-32 -bottom-40 size-[30rem] rounded-full bg-chart-2/15 blur-3xl" />
            <div className="pointer-events-none absolute top-1/3 right-1/4 size-64 rounded-full bg-chart-4/10 blur-3xl" />

            <div className="relative w-full max-w-md">
                <div className="mb-6 flex flex-col items-center gap-4 text-center">
                    <Link
                        href={home()}
                        className="group flex items-center gap-3"
                    >
                        <span className="flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-primary to-chart-4 text-primary-foreground shadow-lg ring-1 shadow-primary/25 ring-white/20 transition-transform duration-300 group-hover:-rotate-6">
                            <AppLogoIcon className="size-7" />
                        </span>
                        <span className="text-left">
                            <span className="block text-lg leading-tight font-extrabold tracking-tight">
                                {name}
                            </span>
                            <span className="block text-[10px] font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                                Run together
                            </span>
                        </span>
                    </Link>

                    <div className="space-y-1.5">
                        <h1 className="text-2xl font-extrabold tracking-tight">
                            {title}
                        </h1>
                        <p className="text-sm text-balance text-muted-foreground">
                            {description}
                        </p>
                    </div>
                </div>

                <div className="rounded-3xl border border-border/70 bg-card/90 p-6 shadow-xl shadow-foreground/5 backdrop-blur-sm sm:p-8">
                    {children}
                </div>

                <p className="mt-6 text-center text-xs text-muted-foreground">
                    Portal event lari untuk pelari, penyelenggara, dan petugas
                    RPC.
                </p>
            </div>
        </div>
    );
}
