<script setup lang="ts">
import AppHeader from '@/components/AppHeader.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ChatLauncher from '@/components/ChatLauncher.vue';
import MobileBottomNav from '@/components/MobileBottomNav.vue';
import PushPrompt from '@/components/PushPrompt.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
        hideMobileHeader?: boolean;
    }>(),
    { breadcrumbs: () => [] },
);
</script>

<template>
    <div class="flex min-h-dvh w-full flex-col bg-background">
        <a
            href="#main-content"
            class="sr-only z-50 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
        >
            Skip to main content
        </a>

        <!-- The dashboard draws its own phone header; every page gets this bar from md up. -->
        <AppHeader :class="{ 'max-md:hidden': hideMobileHeader }" />

        <main
            id="main-content"
            tabindex="-1"
            class="flex w-full min-w-0 flex-1 flex-col overflow-x-clip pb-20 focus:outline-none md:pb-0"
        >
            <!-- A single crumb only repeats the page title, so only deeper pages show the trail. -->
            <div
                v-if="breadcrumbs.length > 1"
                class="mx-auto w-full max-w-7xl px-4 pt-4 md:px-6"
            >
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </div>
            <slot />
        </main>

        <MobileBottomNav />
        <ChatLauncher />
        <PushPrompt />
        <Toaster />
    </div>
</template>
