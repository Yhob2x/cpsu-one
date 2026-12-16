<script setup lang="ts">
import { CheckIcon, CopyIcon } from 'dafyn/vue';

/**
 * Copy icon that cross-fades to a check after copying. Both icons share one grid cell; the blur
 * hides the moment both are half visible. The button's aria-label carries the state, not the icons.
 */
defineProps<{ copied: boolean }>();

const shown = 'opacity-100 scale-100 blur-none';
const hidden = 'opacity-0 scale-50 blur-[2px]';
</script>

<template>
    <span
        class="grid place-items-center *:col-start-1 *:row-start-1"
        aria-hidden="true"
    >
        <CopyIcon
            class="transition-[opacity,scale,filter] duration-150"
            :class="copied ? hidden : shown"
        />
        <CheckIcon
            class="text-primary transition-[opacity,scale,filter] duration-200"
            :class="copied ? shown : hidden"
        />
    </span>
</template>
