export type SystemCard = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    icon: string | null;
    status: 'active' | 'maintenance' | 'retired';
    category: string | null;
    integration_method: string;
    is_favorite: boolean;
    is_new: boolean;
};

/** A Featured News item read from cpsu.edu.ph (links and images are on that site). */
export type NewsItem = {
    title: string;
    url: string;
    image: string | null;
    date: string | null;
};

export type AnnouncementSummary = {
    id: number;
    title: string;
    excerpt: string;
    category: 'general' | 'advisory' | 'emergency' | 'event';
    published_at: string | null;
    is_read: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
};

export type Options = Record<string, string>;
