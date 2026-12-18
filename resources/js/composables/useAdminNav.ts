import {
    CalendarIcon as Calendar,
    MegaphoneIcon as Megaphone,
    ScrollIcon as ScrollText,
    SlidersIcon as Settings2,
    UsersIcon as Users,
} from 'dafyn/vue';
import { computed } from 'vue';
import { usePermissions } from '@/composables/usePermissions';
import type { NavItem } from '@/types';

// Shared by the top bar's Admin menu and the phone Account page; titles match each page's heading.
export function useAdminNav() {
    const { can } = usePermissions();

    return computed<NavItem[]>(() =>
        [
            {
                title: 'Roles',
                href: '/admin/users',
                icon: Users,
                permission: 'users.manage',
            },
            {
                title: 'System directory',
                href: '/admin/systems',
                icon: Settings2,
                permission: 'systems.manage',
            },
            {
                title: 'Announcements',
                href: '/admin/announcements',
                icon: Megaphone,
                permission: 'announcements.manage',
            },
            {
                title: 'Calendar',
                href: '/admin/calendar',
                icon: Calendar,
                permission: 'announcements.manage',
            },
            {
                title: 'Audit logs',
                href: '/admin/audit-logs',
                icon: ScrollText,
                permission: 'audit.view',
            },
        ].filter((item) => can(item.permission)),
    );
}
