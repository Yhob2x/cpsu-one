<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ status: string; label?: string }>();

// Restrained palette: success / warning / danger / neutral, readable in light and dark mode.
const tone = computed(() => {
    switch (props.status) {
        case 'active':
            return 'bg-emerald-50 text-emerald-800 ring-emerald-600/20 dark:bg-emerald-950 dark:text-emerald-300';
        case 'maintenance':
        case 'advisory':
            return 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-950 dark:text-amber-300';
        case 'inactive':
        case 'retired':
        case 'emergency':
        case 'failed':
            return 'bg-red-50 text-red-800 ring-red-600/20 dark:bg-red-950 dark:text-red-300';
        default:
            return 'bg-muted text-muted-foreground ring-border';
    }
});
</script>

<template>
    <span
        class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium capitalize ring-1 ring-inset"
        :class="tone"
    >
        {{ label ?? status.replace('_', ' ') }}
    </span>
</template>
