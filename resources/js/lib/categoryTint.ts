// Full class strings so Tailwind can see them; order is the cycle categories land on.
const tints = [
    'bg-tint-sky text-tint-sky-foreground',
    'bg-tint-amber text-tint-amber-foreground',
    'bg-tint-rose text-tint-rose-foreground',
    'bg-tint-lilac text-tint-lilac-foreground',
    'bg-brand-soft text-primary',
];

/**
 * Wayfinding tint for a system category: the same category always gets the same color,
 * on every page, without a lookup table admins must maintain. Never the only cue: the icon
 * and category name still identify the system.
 */
export function categoryTint(category: string | null): string {
    if (!category) {
        return tints[tints.length - 1];
    }

    let hash = 0;

    for (const ch of category) {
        hash = (hash * 31 + ch.charCodeAt(0)) >>> 0;
    }

    return tints[hash % tints.length];
}
