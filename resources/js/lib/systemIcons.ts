import {
    PhAppWindow as AppWindow,
    PhFileMagnifyingGlass as FileSearch,
    PhGraduationCap as GraduationCap,
    PhPackage as Package,
    PhShoppingCart as ShoppingCart,
    PhTicket as Ticket,
    PhUsers as Users,
} from '@phosphor-icons/vue';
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
