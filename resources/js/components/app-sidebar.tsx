import { Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    Database,
    LayoutGrid,
    ReceiptText,
    ScanLine,
    Store,
    Ticket,
    UserPlus,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboardUrlFor } from '@/lib/navigation';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as adminEventsIndex } from '@/routes/admin/events';
import { index as adminMasterDataIndex } from '@/routes/admin/master-data';
import { index as adminOrdersIndex } from '@/routes/admin/orders';
import { index as adminOrganizersIndex } from '@/routes/admin/organizers';
import { index as adminStaffRequestsIndex } from '@/routes/admin/staff-requests';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { index as eoEventsIndex } from '@/routes/eo/events';
import { index as eoOrdersIndex } from '@/routes/eo/orders';
import { index as eventsIndex } from '@/routes/events';
import { apply as organizerApply } from '@/routes/organizer';
import { index as rpcIndex } from '@/routes/rpc';
import { index as ticketsIndex } from '@/routes/tickets';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const page = usePage();
    const role = page.props.auth.user.role;
    const dashboardUrl = dashboardUrlFor(role, page.props.currentTeam?.slug);

    const mainNavItems: NavItem[] =
        role === 'admin'
            ? [
                  {
                      title: 'Dashboard',
                      href: adminDashboard(),
                      icon: LayoutGrid,
                  },
                  {
                      title: 'Kelola Event',
                      href: adminEventsIndex(),
                      icon: CalendarDays,
                  },
                  {
                      title: 'Pesanan',
                      href: adminOrdersIndex(),
                      icon: ReceiptText,
                  },
                  {
                      title: 'Penyelenggara',
                      href: adminOrganizersIndex(),
                      icon: Store,
                  },
                  {
                      title: 'Pengguna',
                      href: adminUsersIndex(),
                      icon: Users,
                  },
                  {
                      title: 'Petugas RPC',
                      href: adminStaffRequestsIndex(),
                      icon: UserPlus,
                  },
                  {
                      title: 'Data Master',
                      href: adminMasterDataIndex(),
                      icon: Database,
                  },
              ]
            : [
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
              ];

    if (role === 'runner') {
        mainNavItems.push({
            title: 'Tiket Saya',
            href: ticketsIndex(),
            icon: Ticket,
        });
    }

    if (role === 'runner') {
        mainNavItems.push({
            title: 'Jadi EO',
            href: organizerApply(),
            icon: Store,
        });
    }

    if (role === 'staff') {
        mainNavItems.push({
            title: 'Scan RPC',
            href: rpcIndex(),
            icon: ScanLine,
        });
    }

    if (role === 'organizer') {
        mainNavItems.push({
            title: 'Panel EO',
            href: eoEventsIndex(),
            icon: Store,
        });
        mainNavItems.push({
            title: 'Pesanan',
            href: eoOrdersIndex(),
            icon: ReceiptText,
        });
    }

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
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
