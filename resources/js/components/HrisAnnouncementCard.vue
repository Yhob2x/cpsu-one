<script setup lang="ts">
import { CalendarIcon as Calendar } from 'dafyn/vue';

export type HrisAnnouncement = {
    id: number;
    title: string;
    details: string | null;
    /** null = all campuses */
    campus: string | null;
    when: string;
};

defineProps<{ announcement: HrisAnnouncement }>();
</script>

<template>
    <!-- Not a link: HRIS sends the whole announcement, so there is no detail page. -->
    <article class="min-w-0 rounded-2xl bg-brand-soft p-4">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <h3 class="min-w-0 flex-1 font-medium">
                {{ announcement.title }}
            </h3>
            <span
                class="shrink-0 rounded-full bg-background px-2 py-0.5 text-xs font-medium text-primary"
            >
                {{ announcement.campus ?? 'All campuses' }}
            </span>
        </div>
        <p
            v-if="announcement.details"
            class="mt-1 text-sm whitespace-pre-line text-muted-foreground"
        >
            {{ announcement.details }}
        </p>
        <p
            v-if="announcement.when"
            class="mt-2 flex items-center gap-1.5 text-xs text-muted-foreground"
        >
            <Calendar class="size-3.5" aria-hidden="true" />
            {{ announcement.when }}
        </p>
    </article>
</template>
