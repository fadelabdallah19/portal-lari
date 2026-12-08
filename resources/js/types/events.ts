export type EventCatalogStatus =
    | 'coming_soon'
    | 'early_bird'
    | 'open'
    | 'sold_out'
    | 'closed'
    | 'finished';

export type EventStatus = {
    value: EventCatalogStatus;
    label: string;
};

export type EventCategorySummary = {
    id: number;
    name: string;
    distance: string;
    remainingQuota: number;
};

export type EventCard = {
    id: number;
    slug: string;
    name: string;
    startAt: string;
    registrationClose: string;
    venue: string;
    city: string;
    organizer: string;
    status: EventStatus;
    startingPrice: number | null;
    totalQuota: number;
    remainingQuota: number;
    categories: EventCategorySummary[];
};

export type PriceTier = {
    label: string;
    labelText: string;
    price: number;
    startsOn: string;
    endsOn: string;
    isActive: boolean;
    isUpcoming: boolean;
    isEnded: boolean;
};

export type EventCategoryDetail = EventCategorySummary & {
    quota: number;
    minAge: number;
    cutoffMinutes: number;
    priceTiers: PriceTier[];
    racepackItems: string[];
};

export type RpcSlot = {
    id: number;
    startAt: string;
    endAt: string;
    location: string;
    capacity: number;
    remainingCapacity: number;
};

export type EventDetail = Omit<EventCard, 'categories'> & {
    description: string;
    isOrganizer: boolean;
    gpxPath: string | null;
    daySchedule: string | null;
    routeFileAvailable: boolean;
    routeCoordinates: Array<{ latitude: number; longitude: number }>;
    resultsAvailable: boolean;
    categories: EventCategoryDetail[];
    rpcSlots: RpcSlot[];
};

export type EventResult = {
    id: number;
    rank: number | null;
    bib: string | null;
    name: string;
    finishTimeSeconds: number;
};

export type EventResultCategory = {
    id: number;
    name: string;
    distance: string;
    results: EventResult[];
};

export type EventFilters = {
    q: string;
    city: string;
    month: string;
    distance: string;
};

export type DistanceOption = {
    code: string;
    km: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    current_page: number;
    data: T[];
    first_page_url: string;
    from: number | null;
    last_page: number;
    last_page_url: string;
    links: PaginationLink[];
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number | null;
    total: number;
};
