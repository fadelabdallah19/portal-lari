import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { dashboard as eoDashboard } from '@/routes/eo';
import { index as eventsIndex } from '@/routes/events';
import { dashboard as rpcDashboard } from '@/routes/rpc';

export function dashboardUrlFor(
    role: string | null | undefined,
    currentTeamSlug: string | null | undefined,
): string {
    switch (role) {
        case 'admin':
            return adminDashboard().url;
        case 'organizer':
            return eoDashboard().url;
        case 'staff':
            return rpcDashboard().url;
        default:
            return currentTeamSlug
                ? dashboard(currentTeamSlug).url
                : eventsIndex().url;
    }
}
