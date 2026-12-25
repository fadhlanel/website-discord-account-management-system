export interface AuthUser {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
}

export interface FlashMessages {
    success: string | null;
    error: string | null;
    bot_token?: string | null;
}

export interface SharedPageProps {
    appName: string;
    auth: { user: AuthUser | null };
    flash: FlashMessages;
    business: { name: string; currency_symbol: string };
    [key: string]: unknown;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: PaginationLink[];
}

export type OrderStatus = 'pending' | 'processing' | 'completed' | 'cancelled';
export type PaymentStatus = 'unpaid' | 'processing' | 'paid' | 'refunded';
export type TransactionStatus = 'processing' | 'paid' | 'refunded';
export type AccountStatus = 'available' | 'reserved' | 'sold';
export type CustomerSource = 'discord' | 'whatsapp' | 'manual';
export type TicketStatus = 'open' | 'in_progress' | 'resolved' | 'closed';
export type TicketPriority = 'low' | 'medium' | 'high';

export type AccountCategory = 'discord' | 'free_fire';
export type BindStatus = 'active' | 'inactive';
export type BindMode = 'sepaket' | 'tidak_sepaket';

export interface AccountScreenshotItem {
    id: number;
    name: string;
    url: string;
    download_url: string;
}

export interface AccountItem {
    id: number;
    code: string;
    category: AccountCategory;
    discord_username: string | null;
    email: string | null;
    bind_status: BindStatus | null;
    bind_mode: BindMode | null;
    bind_email: string | null;
    account_type: string;
    account_created_at: string | null;
    account_age: string | null;
    price: number;
    status: AccountStatus;
    notes: string | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface CustomerOption {
    id: number;
    name: string;
    email?: string | null;
}

export interface SelectAccountOption {
    id: number;
    code: string;
    discord_username: string;
    account_type: string;
    account_age: string | null;
    price: number;
    status: AccountStatus;
    selected?: boolean;
}

export interface StatusOption {
    value: string;
    label: string;
}
