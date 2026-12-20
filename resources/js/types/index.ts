export interface User {
    id: number;
    name: string;
    email: string;
}

export interface SharedData {
    name: string;
    auth: { user: User | null };
    [key: string]: unknown;
}

export interface ReadingSummary {
    id: number;
    date: string;
    title: string;
    category: string | null;
    excerpt: string;
    reading_time: number;
    liked: boolean;
    read: boolean;
}

export interface CategoryOption {
    id: number;
    name: string;
}

export type ReadingStatus = 'all' | 'unread' | 'read' | 'liked';

export interface ReadingFilters {
    search: string;
    category: number | null;
    status: ReadingStatus;
}

export interface Reading {
    id: number;
    date: string;
    title: string;
    category: string | null;
    content: string;
    reading_time: number;
    liked: boolean;
    read: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}
