import type { EventCatalogStatus } from '@/types';

const currencyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

export const eventStatusClasses: Record<EventCatalogStatus, string> = {
    coming_soon:
        'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300',
    early_bird:
        'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300',
    open: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900/60 dark:bg-sky-950/40 dark:text-sky-300',
    sold_out:
        'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300',
    closed: 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-300',
    finished:
        'border-zinc-200 bg-zinc-100 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900/50 dark:text-zinc-400',
};

export function formatEventPrice(value: number | null): string {
    return value === null ? 'TBA' : currencyFormatter.format(value);
}

export function formatEventDate(value: string): string {
    const normalized = /^\d{4}-\d{2}-\d{2}$/.test(value)
        ? `${value}T00:00:00`
        : value;

    return dateFormatter.format(new Date(normalized));
}

/**
 * Convert a `datetime-local` value (browser local time) to an ISO instant.
 */
export function localDateTimeToUtcIso(value: string): string {
    if (!value) {
        return value;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? value : date.toISOString();
}

export function formatEventDateTime(value: string): string {
    return dateTimeFormatter.format(new Date(value));
}

export function formatFinishTime(seconds: number | null): string {
    if (seconds === null) {
        return '-';
    }

    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const remainingSeconds = seconds % 60;

    return [hours, minutes, remainingSeconds]
        .map((value) => value.toString().padStart(2, '0'))
        .join(':');
}

export function quotaPercentage(remaining: number, total: number): number {
    if (total <= 0) {
        return 0;
    }

    return Math.max(0, Math.min(100, Math.round((remaining / total) * 100)));
}

export function paginationLabel(label: string): string {
    return label
        .replace('&laquo;', '«')
        .replace('&raquo;', '»')
        .replace('&hellip;', '…');
}
