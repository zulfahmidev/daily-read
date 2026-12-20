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
    category: string;
    excerpt: string;
    reading_time: number;
    liked: boolean;
}

export interface Reading {
    id: number;
    date: string;
    title: string;
    category: string;
    content: string;
    reading_time: number;
    liked: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}
