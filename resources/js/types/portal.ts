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
    finishTimeSeconds: number | null;
    finishRank: number | null;
    status: string;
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

export type RpcRegistration = {
    id: number;
    name: string;
    bib: string | null;
    category: string;
    event: string;
    status: string;
};

export type RpcHandover = {
    desk: string;
    receiverType: string;
    receiverName: string;
    handedAt: string;
    syncedOffline: boolean;
};

export type RpcScanResult = {
    status: 'ready' | 'already_handed_over' | 'invalid';
    message?: string;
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
    publishedAt: string | null;
    categories: EoCategory[];
    rpcSlots: EoRpcSlot[];
    promoCodes: EoPromoCode[];
    staff: EoStaff[];
    jerseyStocks: EoJerseyStock[];
    stats: {
        paidRegistrations: number;
        pendingRegistrations: number;
        revenue: number;
        handovers: number;
    };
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
};

export type AdminStats = {
    organizers: number;
    pendingOrganizers: number;
    events: number;
    pendingEvents: number;
    paidOrders: number;
    revenue: number;
    paidRegistrations: number;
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
};
