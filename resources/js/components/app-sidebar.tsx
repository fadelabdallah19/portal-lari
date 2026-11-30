import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarDays,
    FolderGit2,
    LayoutGrid,
    ScanLine,
    ShieldCheck,
    Store,
    Ticket,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { TeamSwitcher } from '@/components/team-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { index as eoEventsIndex } from '@/routes/eo/events';
import { index as eventsIndex } from '@/routes/events';
import { apply as organizerApply } from '@/routes/organizer';
import { index as rpcIndex } from '@/routes/rpc';
import { index as ticketsIndex } from '@/routes/tickets';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const page = usePage();
    const dashboardUrl = page.props.currentTeam
        ? dashboard(page.props.currentTeam.slug)
        : '/';
    const role = page.props.auth.user.role;

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboardUrl,
            icon: LayoutGrid,
        },
        {
            title: 'Event',
            href: eventsIndex(),
            icon: CalendarDays,
        },
        {
            title: 'Tiket Saya',
            href: ticketsIndex(),
            icon: Ticket,
        },
    ];

    if (role === 'runner') {
        mainNavItems.push({
            title: 'Jadi EO',
            href: organizerApply(),
            icon: Store,
        });
    }

    if (role === 'staff' || role === 'admin') {
        mainNavItems.push({
            title: 'Scan RPC',
            href: rpcIndex(),
            icon: ScanLine,
        });
    }

    if (role === 'organizer' || role === 'admin') {
        mainNavItems.push({
            title: 'Panel EO',
            href: eoEventsIndex(),
            icon: Store,
        });
    }

    if (role === 'admin') {
        mainNavItems.push({
            title: 'Admin',
            href: adminDashboard(),
            icon: ShieldCheck,
        });
        mainNavItems.push({
            title: 'Pengguna',
            href: adminUsersIndex(),
            icon: Users,
        });
    }

    const footerNavItems: NavItem[] = [
        {
            title: 'Repository',
            href: 'https://github.com/laravel/react-starter-kit',
            icon: FolderGit2,
        },
        {
            title: 'Documentation',
            href: 'https://laravel.com/docs/starter-kits#react',
            icon: BookOpen,
        },
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboardUrl} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <TeamSwitcher />
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
