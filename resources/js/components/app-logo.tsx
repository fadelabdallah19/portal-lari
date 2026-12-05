import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    const { name } = usePage().props;

    return (
        <>
            <div className="flex aspect-square size-9 items-center justify-center rounded-xl bg-linear-to-br from-primary to-chart-4 text-primary-foreground shadow-lg ring-1 shadow-primary/20 ring-white/20">
                <AppLogoIcon className="size-6" />
            </div>
            <div className="ml-2 grid flex-1 text-left">
                <span className="truncate text-sm leading-tight font-extrabold tracking-tight">
                    {name}
                </span>
                <span className="text-[10px] font-semibold tracking-[0.18em] text-sidebar-foreground/55 uppercase">
                    Run together
                </span>
            </div>
        </>
    );
}
