import {
    AppWindowIcon as AppWindow,
    FileSearchIcon as FileSearch,
    GraduationCapIcon as GraduationCap,
    PackageIcon as Package,
    CartIcon as ShoppingCart,
    TicketIcon as Ticket,
    UsersIcon as Users,
} from 'dafyn/vue';
import type { Component as IconComponent } from 'vue';

// Admins pick an icon name; unknown names fall back to a generic window icon.
const icons: Record<string, IconComponent> = {
    users: Users,
    'graduation-cap': GraduationCap,
    'shopping-cart': ShoppingCart,
    'file-search': FileSearch,
    package: Package,
    ticket: Ticket,
};

export const systemIcon = (name: string | null): IconComponent =>
    icons[name ?? ''] ?? AppWindow;
