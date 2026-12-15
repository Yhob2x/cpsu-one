<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import MobileBottomNav from '@/components/MobileBottomNav.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
    hideMobileHeader?: boolean;
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <a
            href="#main-content"
            class="sr-only z-50 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
        >
            Skip to main content
        </a>
        <AppSidebar />
        <AppContent
            id="main-content"
            tabindex="-1"
            variant="sidebar"
            class="min-w-0 overflow-x-clip pb-20 focus:outline-none md:pb-0"
        >
            <!-- On phones a lone crumb only repeats the page title, so the bar is dropped. -->
            <AppSidebarHeader
                :breadcrumbs="breadcrumbs"
                :class="{
                    'max-md:hidden':
                        hideMobileHeader || breadcrumbs.length <= 1,
                }"
            />
            <slot />
        </AppContent>
        <MobileBottomNav />
        <Toaster />
    </AppShell>
</template>
