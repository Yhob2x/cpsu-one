<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Component as IconComponent } from 'vue';

/**
 * Round icon shortcut for the dashboard grid. `external` links go through the audited
 * launch route as a plain <a>; no href renders a disabled tile (system under maintenance).
 */
defineProps<{
    label: string;
    icon: IconComponent;
    href?: string;
    external?: boolean;
    isNew?: boolean;
    badge?: number;
    title?: string;
    /** Background + icon color classes, e.g. from categoryTint(). */
    tint?: string;
}>();
</script>

<template>
    <component
        :is="!href ? 'div' : external ? 'a' : Link"
        :href="href"
        :target="external ? '_blank' : undefined"
        :rel="external ? 'noopener noreferrer' : undefined"
        :aria-disabled="href ? undefined : 'true'"
        :title="title ?? label"
        class="group flex min-w-0 flex-col items-center gap-2 rounded-2xl py-1 text-center focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        :class="
            href
                ? 'transition-[scale] duration-150 active:scale-[0.96]'
                : 'opacity-50'
        "
    >
        <!-- Circle fills its grid column up to 64/72px, so a row of four fits on a 320px phone. -->
        <span class="relative w-full max-w-16 sm:max-w-[4.5rem]">
            <!-- eGovPH-style: one pale circle for every service, Dafyn's own two-tone (duo) icon in CPSU green. -->
            <span
                class="flex aspect-square w-full items-center justify-center rounded-full ring-primary/30 transition group-hover:ring-2"
                :class="tint ?? 'bg-brand-soft text-primary'"
            >
                <component
                    :is="icon"
                    variant="duo"
                    class="size-7 sm:size-8"
                    aria-hidden="true"
                />
            </span>
            <span
                v-if="badge"
                class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-destructive px-1 text-2xs font-semibold text-white ring-2 ring-background"
            >
                {{ badge > 99 ? '99+' : badge }}
                <span class="sr-only">unread</span>
            </span>
            <span
                v-else-if="isNew"
                class="absolute -top-1 -right-2 rounded-md bg-destructive px-1.5 py-0.5 text-2xs leading-none font-semibold text-white ring-2 ring-background"
            >
                New
            </span>
        </span>
        <!-- One line with an ellipsis, like a phone's home screen: a long code (SNOWTICKETING) never runs into its neighbour. The full text stays in the DOM for screen readers. -->
        <span
            class="w-full truncate text-2xs leading-tight font-medium sm:text-sm"
        >
            {{ label }}
        </span>
        <span v-if="!href" class="text-2xs text-muted-foreground">
            Unavailable
        </span>
        <span v-else-if="external" class="sr-only">(opens in a new tab)</span>
    </component>
</template>
