import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="relative grid h-dvh flex-col items-center justify-center px-8 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0">
            <div className="relative hidden h-full flex-col overflow-hidden bg-sidebar p-10 text-sidebar-foreground lg:flex">
                <div className="absolute -top-24 -left-24 size-96 rounded-full bg-primary/30 blur-3xl" />
                <div className="absolute -right-24 bottom-0 size-96 rounded-full bg-chart-2/20 blur-3xl" />
                <Link
                    href={home()}
                    className="relative z-20 flex items-center gap-3 text-lg font-extrabold tracking-tight"
                >
                    <span className="flex size-11 items-center justify-center rounded-2xl bg-linear-to-br from-primary to-chart-4 text-primary-foreground shadow-lg shadow-primary/25">
                        <AppLogoIcon className="size-7" />
                    </span>
                    {name}
                </Link>
                <div className="relative z-20 mt-auto max-w-sm">
                    <p className="text-xs font-semibold tracking-[0.2em] text-sidebar-foreground/50 uppercase">
                        Run together
                    </p>
                    <p className="mt-3 text-3xl leading-tight font-extrabold tracking-tight">
                        Satu portal untuk semua langkah lari kamu.
                    </p>
                    <p className="mt-4 text-sm text-sidebar-foreground/65">
                        Temukan event, kelola tiket, dan siapkan race pack
                        berikutnya.
                    </p>
                </div>
            </div>
            <div className="w-full lg:p-8">
                <div className="mx-auto flex w-full flex-col justify-center space-y-6 sm:w-[350px]">
                    <Link
                        href={home()}
                        className="relative z-20 flex items-center justify-center gap-3 lg:hidden"
                    >
                        <span className="flex size-11 items-center justify-center rounded-2xl bg-linear-to-br from-primary to-chart-4 text-primary-foreground shadow-lg shadow-primary/25">
                            <AppLogoIcon className="size-7" />
                        </span>
                        <span className="text-lg font-extrabold tracking-tight">
                            {name}
                        </span>
                    </Link>
                    <div className="flex flex-col items-start gap-2 text-left sm:items-center sm:text-center">
                        <h1 className="text-2xl font-extrabold tracking-tight">
                            {title}
                        </h1>
                        <p className="text-sm text-balance text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
