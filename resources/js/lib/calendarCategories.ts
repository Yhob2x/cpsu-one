// Calendar of activities: one look per category (App\Models\CalendarEvent::CATEGORIES), shared by the dashboard and Admin → Calendar.
// Full class strings so Tailwind can see them. Color is never the only cue: the category name is shown too.
export const calendarCategories: Record<
    string,
    { label: string; pill: string; dot: string }
> = {
    holiday: {
        label: 'Regular holiday',
        pill: 'bg-tint-rose text-tint-rose-foreground',
        dot: 'bg-tint-rose-foreground',
    },
    special: {
        label: 'Special non-working day',
        pill: 'bg-tint-amber text-tint-amber-foreground',
        dot: 'bg-tint-amber-foreground',
    },
    academic: {
        label: 'Academic',
        pill: 'bg-brand-soft text-primary',
        dot: 'bg-primary',
    },
    deadline: {
        label: 'Deadline',
        pill: 'bg-tint-lilac text-tint-lilac-foreground',
        dot: 'bg-tint-lilac-foreground',
    },
    event: {
        label: 'Event',
        pill: 'bg-tint-sky text-tint-sky-foreground',
        dot: 'bg-tint-sky-foreground',
    },
};

export type CalendarEntry = {
    id: number;
    title: string;
    category: string;
    /** Y-m-d */
    start: string;
    /** Y-m-d; null = one day */
    end: string | null;
};

/** "2026-12-15" → a local Date (not UTC midnight, which can show as the day before). */
export const localDate = (iso: string) => {
    const [y, m, d] = iso.split('-').map(Number);
    return new Date(y, m - 1, d);
};

/** "Dec 15" or "Dec 15 – Dec 18". */
export const dateRange = (e: CalendarEntry) => {
    const f = (iso: string) =>
        localDate(iso).toLocaleDateString(undefined, {
            month: 'short',
            day: 'numeric',
        });
    return e.end && e.end !== e.start
        ? `${f(e.start)} – ${f(e.end)}`
        : f(e.start);
};
