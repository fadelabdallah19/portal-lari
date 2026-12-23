import type { EventStatus } from './events';

export type CheckoutCategory = {
    id: number;
    name: string;
    distance: string;
    quota: number;
    remainingQuota: number;
    minAge: number;
    cutoffMinutes: number | null;
    price: number | null;
    priceTierLabel: string | null;
};

export type CheckoutRpcSlot = {
    id: number;
    startAt: string;
    endAt: string;
    location: string;
    capacity: number;
    remainingCapacity: number;
};

export type CheckoutEvent = {
    id: number;
    slug: string;
    name: string;
    city: string;
    venue: string;
    organizer: string;
    startAt: string;
    registrationClose: string;
    status: EventStatus;
    categories: CheckoutCategory[];
    rpcSlots: CheckoutRpcSlot[];
};

export type RunnerProfile = {
    name: string;
    email: string;
    phone: string | null;
    birthDate: string | null;
    jerseySize: string | null;
    emergencyName: string | null;
    emergencyPhone: string | null;
};

export type PaymentRegistration = {
    id: number;
    name: string;
    category: string;
    price: number;
    bib: string | null;
};

export type PaymentRecord = {
    gatewayRef: string;
    method: string | null;
    amount: number;
    status: string;
    paidAt: string | null;
};

export type PaymentOrder = {
    id: number;
    code: string;
    status: string;
    subtotal: number;
    discount: number;
    fee: number;
    total: number;
    expiresAt: string | null;
    paidAt: string | null;
    event: {
        slug: string | null;
        name: string | null;
    };
    registrations: PaymentRegistration[];
    payments: PaymentRecord[];
};

export type TicketSummary = {
    id: number;
    event: string;
    eventSlug: string;
    category: string;
    bib: string | null;
    status: string;
    racepackStatus: 'paid' | 'prepared' | 'ready' | 'collected';
    startAt: string;
    venue: string;
    rpcLocation: string | null;
    rpcStartAt: string | null;
};

export type PendingOrder = {
    id: number;
    code: string;
    total: number;
    expiresAt: string | null;
    event: string | null;
    eventSlug: string | null;
};

export type DashboardStats = {
    paidTickets: number;
    upcomingTickets: number;
    pendingOrders: number;
    organizerStatus: string | null;
};

export type DashboardRecommendedEvent = {
    id: number;
    slug: string;
    name: string;
    startAt: string;
    city: string;
    organizer: string;
};

export type TicketHandover = {
    receiverName: string;
    receiverType: string;
    handedAt: string;
    desk: string;
};

export type TicketDetail = {
    id: number;
    participantName: string;
    participantEmail: string;
    bib: string | null;
    jerseySize: string;
    finishTimeSeconds: number | null;
    finishRank: number | null;
    status: string;
    racepackStatus: 'paid' | 'prepared' | 'ready' | 'collected';
    proxyName: string | null;
    event: {
        id: number;
        slug: string;
        name: string;
        startAt: string;
        venue: string;
        city: string | null;
    };
    category: string;
    rpcSlot: {
        location: string;
        startAt: string;
        endAt: string;
    } | null;
    handover: TicketHandover | null;
    qr: {
        payload: string;
        svg: string;
    } | null;
};

export type RpcEvent = {
    id: number;
    name: string;
    startAt: string;
    venue: string;
};

export type RpcDashboardStats = {
    events: number;
    paidRegistrations: number;
    handovers: number;
    remaining: number;
};

export type RpcDashboardEvent = {
    id: number;
    name: string;
    startAt: string;
    venue: string;
    desk: string | null;
    paidRegistrations: number;
    handovers: number;
    remaining: number;
};

export type RpcRecentHandover = {
    id: number;
    participantName: string;
    bib: string | null;
    event: string;
    desk: string;
    handedAt: string;
};

export type RpcRegistration = {
    id: number;
    name: string;
    bib: string | null;
    category: string;
    event: string;
    status: string;
    racepackItems: string[];
};

export type RpcHandover = {
    desk: string;
    receiverType: string;
    receiverName: string;
    handedAt: string;
    syncedOffline: boolean;
};

export type RpcScanResult = {
    status:
        | 'ready'
        | 'already_handed_over'
        | 'handed_over'
        | 'already_synced'
        | 'invalid';
    message?: string;
    qrPayload?: string;
    registration?: RpcRegistration;
    handover?: RpcHandover | null;
};

export type EoEventSummary = {
    id: number;
    slug: string;
    name: string;
    city: string;
    startAt: string;
    status: string;
    paidRegistrations: number;
    pendingRegistrations: number;
    handovers: number;
};

export type EoDashboardStats = {
    events: number;
    publishedEvents: number;
    submittedEvents: number;
    revisionEvents: number;
    paidRegistrations: number;
    pendingRegistrations: number;
    revenue: number;
    handovers: number;
};

export type EoDashboardEvent = {
    id: number;
    name: string;
    city: string;
    startAt: string;
    status: string;
    paidRegistrations: number;
    pendingRegistrations: number;
    handovers: number;
};

export type EoAttentionEvent = {
    id: number;
    name: string;
    city: string;
    status: string;
    reviewNote: string | null;
    updatedAt: string | null;
};

export type EoPriceTier = {
    id: number;
    label: string;
    price: number;
    startsOn: string;
    endsOn: string;
};

export type EoRacepackItem = {
    id: number;
    name: string;
};

export type EoCategory = {
    id: number;
    name: string;
    distance: string;
    distanceId: number;
    bibPrefix: string;
    quota: number;
    remainingQuota: number;
    minAge: number;
    cutoffMinutes: number | null;
    activePrice: number | null;
    priceTiers: EoPriceTier[];
    racepackItems: EoRacepackItem[];
};

export type EoRpcSlot = {
    id: number;
    startAt: string;
    endAt: string;
    location: string;
    capacity: number;
    remainingCapacity: number;
};

export type EoPromoCode = {
    id: number;
    code: string;
    type: string;
    value: number;
    maxUse: number | null;
    used: number;
};

export type EoStaff = {
    id: number;
    name: string;
    email: string;
    desk: string;
};

export type EoStaffRequest = {
    id: number;
    name: string;
    email: string;
    desk: string;
    status: string;
    reviewNote: string | null;
    createdAt: string | null;
};

export type AdminStaffRequest = {
    id: number;
    event: string;
    requester: string;
    requesterEmail: string;
    user: string | null;
    name: string;
    email: string;
    desk: string;
    status: string;
    reviewNote: string | null;
    reviewer: string | null;
    reviewedAt: string | null;
    createdAt: string | null;
};

export type EoJerseyStock = {
    size: string;
    prepared: number;
    issued: number;
    remaining: number;
};

export type EoEventDetail = {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    cityId: number;
    city: string;
    venue: string;
    startAt: string;
    registrationClose: string;
    status: string;
    gpxPath: string | null;
    daySchedule: string | null;
    documents: { gpx: boolean; permit: boolean; medical_plan: boolean };
    publishedAt: string | null;
    cancelledAt: string | null;
    cancellationReason: string | null;
    reviewNote: string | null;
    categories: EoCategory[];
    rpcSlots: EoRpcSlot[];
    promoCodes: EoPromoCode[];
    staff: EoStaff[];
    staffRequests: EoStaffRequest[];
    jerseyStocks: EoJerseyStock[];
    stats: {
        paidRegistrations: number;
        pendingRegistrations: number;
        revenue: number;
        handovers: number;
        revenueByCategory: Array<{ category: string; revenue: number }>;
        revenueByMethod: Array<{ method: string; revenue: number }>;
    };
    announcements: Array<{
        id: number;
        category: string;
        subject: string;
        recipientCount: number;
        createdAt: string | null;
    }>;
};

export type JerseySizeOption = {
    id: number;
    size: string;
    sort_order: number;
};

export type EoRacepackRegistration = {
    id: number;
    bib: string | null;
    name: string;
    category: string;
    jerseySize: string;
    rpcLocation: string | null;
    rpcStartAt: string | null;
    handedOverAt: string | null;
    receiverName: string | null;
    handoverId: number | null;
    proofAvailable: boolean;
    itemsChecked: string[];
    racepackStatus: 'paid' | 'prepared' | 'ready' | 'collected';
};

export type AdminStats = {
    organizers: number;
    pendingOrganizers: number;
    events: number;
    activeEvents: number;
    pendingEvents: number;
    paidRegistrations: number;
    pendingRegistrations: number;
    revenue: number;
};

export type AdminOrganizer = {
    id: number;
    name: string;
    user: string;
    email: string;
    status: string;
    eventsCount: number;
    verifiedAt: string | null;
    reviewNote: string | null;
    documents: Array<{ label: string; url: string }>;
};

export type AdminUser = {
    id: number;
    name: string;
    email: string;
    role: string;
    organizerStatus: string | null;
    createdAt: string | null;
};

export type AdminEvent = {
    id: number;
    slug: string;
    name: string;
    organizer: string;
    city: string;
    startAt: string;
    status: string;
    publishedAt: string | null;
    cancelledAt: string | null;
    cancellationReason: string | null;
    documents: {
        gpx: string | null;
        permit: string | null;
        medicalPlan: string | null;
    };
};

export type OrderSummary = {
    id: number;
    code: string;
    status: string;
    total: number;
    user: string | null;
    email: string | null;
    event: string | null;
    participants: number;
    paidAt: string | null;
    createdAt: string | null;
};

export type AdminAuditLog = {
    id: number;
    action: string;
    user: string | null;
    email: string | null;
    subjectType: string | null;
    subjectId: number | null;
    meta: Record<string, unknown> | null;
    ipAddress: string | null;
    createdAt: string | null;
};
