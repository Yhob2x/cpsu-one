<script setup lang="ts">
import AppLayout from '@/layouts/app/AppHeaderLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [], hideMobileHeader = false } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
    /** Pages that draw their own mobile header (the dashboard) hide the default bar below md. */
    hideMobileHeader?: boolean;
}>();
</script>

<template>
    <AppLayout
        :breadcrumbs="breadcrumbs"
        :hide-mobile-header="hideMobileHeader"
    >
        <slot />
    </AppLayout>
</template>
