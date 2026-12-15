<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    PhAppWindow as AppWindow,
    PhSquaresFour as LayoutGrid,
    PhLifebuoy as Lifebuoy,
    PhMegaphone as Megaphone,
    PhUser as UserRound,
} from '@phosphor-icons/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useAdminNav } from '@/composables/useAdminNav';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'Services', href: '/systems', icon: AppWindow },
    { title: 'Updates', href: '/announcements', icon: Megaphone },
    { title: 'My Profile', href: '/settings/profile', icon: UserRound },
    { title: 'Help', href: '/help', icon: Lifebuoy },
];

const adminNavItems = useAdminNav();
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain label="Employee" :items="mainNavItems" />
            <NavMain
                v-if="adminNavItems.length"
                label="Administration"
                :items="adminNavItems"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
