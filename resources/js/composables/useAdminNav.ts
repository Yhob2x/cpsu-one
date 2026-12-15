import {
    PhMegaphone as Megaphone,
    PhScroll as ScrollText,
    PhSlidersHorizontal as Settings2,
    PhUsers as Users,
} from '@phosphor-icons/vue';
import { computed } from 'vue';
import { usePermissions } from '@/composables/usePermissions';
import type { NavItem } from '@/types';

// Shared by the desktop sidebar and the mobile Account page.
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
                title: 'System Directory',
                href: '/admin/systems',
                icon: Settings2,
                permission: 'systems.manage',
            },
            {
                title: 'Manage announcements',
                href: '/admin/announcements',
                icon: Megaphone,
                permission: 'announcements.manage',
            },
            {
                title: 'Audit Logs',
                href: '/admin/audit-logs',
                icon: ScrollText,
                permission: 'audit.view',
            },
        ].filter((item) => can(item.permission)),
    );
}
