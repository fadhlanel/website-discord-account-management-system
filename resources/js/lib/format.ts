import { format, formatDistanceToNowStrict, parseISO } from 'date-fns';
import { id as idLocale } from 'date-fns/locale';

export function formatCurrency(value: number, symbol = 'Rp'): string {
    const formatted = new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 0,
    }).format(Math.round(value));

    return `${symbol}${formatted}`;
}

export function formatCurrencyCompact(value: number, symbol = 'Rp'): string {
    if (Math.abs(value) >= 1_000_000_000) {
        return `${symbol}${(value / 1_000_000_000).toFixed(1).replace('.', ',')} M`;
    }

    if (Math.abs(value) >= 1_000_000) {
        return `${symbol}${(value / 1_000_000).toFixed(1).replace('.', ',')} jt`;
    }

    if (Math.abs(value) >= 1_000) {
        return `${symbol}${(value / 1_000).toFixed(0)} rb`;
    }

    return formatCurrency(value, symbol);
}

export function formatNumber(value: number): string {
    return new Intl.NumberFormat('id-ID').format(value);
}

export function formatDate(iso: string | null | undefined): string {
    if (!iso) {
        return '—';
    }

    return format(parseISO(iso), 'd MMM yyyy', { locale: idLocale });
}

export function formatDateTime(iso: string | null | undefined): string {
    if (!iso) {
        return '—';
    }

    return format(parseISO(iso), 'd MMM yyyy • HH:mm', { locale: idLocale });
}

export function formatTime(iso: string | null | undefined): string {
    if (!iso) {
        return '—';
    }

    return format(parseISO(iso), 'HH:mm', { locale: idLocale });
}

export function formatRelative(iso: string | null | undefined): string {
    if (!iso) {
        return '—';
    }

    return formatDistanceToNowStrict(parseISO(iso), { addSuffix: true, locale: idLocale });
}

export function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}

export type BadgeVariant = 'neutral' | 'success' | 'warning' | 'danger' | 'info' | 'lime' | 'violet';

interface StatusMeta {
    label: string;
    variant: BadgeVariant;
}

export const orderStatusMeta: Record<string, StatusMeta> = {
    pending: { label: 'Pending', variant: 'neutral' },
    processing: { label: 'Processing', variant: 'info' },
    completed: { label: 'Completed', variant: 'success' },
    cancelled: { label: 'Cancelled', variant: 'danger' },
};

export const paymentStatusMeta: Record<string, StatusMeta> = {
    unpaid: { label: 'Unpaid', variant: 'neutral' },
    processing: { label: 'Processing', variant: 'warning' },
    paid: { label: 'Paid', variant: 'success' },
    refunded: { label: 'Refunded', variant: 'violet' },
};

export const accountStatusMeta: Record<string, StatusMeta> = {
    available: { label: 'Available', variant: 'success' },
    reserved: { label: 'Reserved', variant: 'warning' },
    sold: { label: 'Sold', variant: 'violet' },
};

export const customerSourceMeta: Record<string, StatusMeta> = {
    discord: { label: 'Discord', variant: 'violet' },
    whatsapp: { label: 'WhatsApp', variant: 'success' },
    manual: { label: 'Manual', variant: 'neutral' },
};

export const ticketStatusMeta: Record<string, StatusMeta> = {
    open: { label: 'Open', variant: 'info' },
    in_progress: { label: 'In Progress', variant: 'warning' },
    resolved: { label: 'Resolved', variant: 'success' },
    closed: { label: 'Closed', variant: 'neutral' },
};

export const ticketPriorityMeta: Record<string, StatusMeta> = {
    low: { label: 'Low', variant: 'neutral' },
    medium: { label: 'Medium', variant: 'info' },
    high: { label: 'High', variant: 'danger' },
};

export const paymentMethodLabels: Record<string, string> = {
    bank_transfer: 'Bank Transfer',
    cash: 'Cash',
    qris: 'QRIS',
    e_wallet: 'E-Wallet',
};

export const paymentMethods = [
    { value: 'bank_transfer', label: 'Bank Transfer' },
    { value: 'cash', label: 'Cash' },
    { value: 'qris', label: 'QRIS' },
    { value: 'e_wallet', label: 'E-Wallet' },
];
