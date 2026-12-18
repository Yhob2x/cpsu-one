<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarIcon as Calendar,
    ChevronLeftIcon as ChevronLeft,
    ChevronRightIcon as ChevronRight,
} from 'dafyn/vue';
import { computed } from 'vue';
import ConfirmAction from '@/components/ConfirmAction.vue';
import EmptyState from '@/components/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import type { CalendarEntry } from '@/lib/calendarCategories';
import {
    calendarCategories,
    dateRange,
    localDate,
} from '@/lib/calendarCategories';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Calendar', href: '/admin/calendar' }],
    },
});

const props = defineProps<{ year: number; events: CalendarEntry[] }>();

// Grouped by the month each entry starts in.
const months = computed(() => {
    const groups = new Map<string, CalendarEntry[]>();
    for (const e of props.events) {
        const label = localDate(e.start).toLocaleDateString(undefined, {
            month: 'long',
        });
        groups.set(label, [...(groups.get(label) ?? []), e]);
    }
    return [...groups];
});

const destroy = (id: number, done: () => void) =>
    router.delete(`/admin/calendar/${id}`, {
        preserveScroll: true,
        onFinish: done,
    });
</script>

<template>
    <Head title="Calendar" />

    <div
        class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 px-4 py-6 md:px-6"
    >
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Calendar"
                description="The calendar of activities on every employee's dashboard: holidays, deadlines, exams and events."
            />
            <Button as-child
                ><Link href="/admin/calendar/create">New entry</Link></Button
            >
        </div>

        <div class="flex items-center gap-1">
            <Button variant="ghost" size="icon" as-child>
                <Link
                    :href="`/admin/calendar?year=${year - 1}`"
                    :aria-label="`Year ${year - 1}`"
                >
                    <ChevronLeft class="size-5" aria-hidden="true" />
                </Link>
            </Button>
            <p class="min-w-16 text-center font-semibold tabular-nums">
                {{ year }}
            </p>
            <Button variant="ghost" size="icon" as-child>
                <Link
                    :href="`/admin/calendar?year=${year + 1}`"
                    :aria-label="`Year ${year + 1}`"
                >
                    <ChevronRight class="size-5" aria-hidden="true" />
                </Link>
            </Button>
            <span class="ml-2 text-sm text-muted-foreground"
                >{{ events.length }} entries</span
            >
        </div>

        <div v-if="events.length" class="flex flex-col gap-6">
            <section v-for="[month, rows] in months" :key="month">
                <h2 class="mb-2 text-sm font-semibold text-muted-foreground">
                    {{ month }}
                </h2>
                <div class="overflow-x-auto rounded-2xl border">
                    <table class="w-full text-left text-sm">
                        <tbody class="divide-y">
                            <tr v-for="e in rows" :key="e.id">
                                <td
                                    class="w-36 px-4 py-3 whitespace-nowrap tabular-nums"
                                >
                                    {{ dateRange(e) }}
                                </td>
                                <td class="px-4 py-3 font-medium">
                                    {{ e.title }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap"
                                        :class="
                                            calendarCategories[e.category]?.pill
                                        "
                                        >{{
                                            calendarCategories[e.category]
                                                ?.label ?? e.category
                                        }}</span
                                    >
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            as-child
                                        >
                                            <Link
                                                :href="`/admin/calendar/${e.id}/edit`"
                                                >Edit
                                                <span class="sr-only">{{
                                                    e.title
                                                }}</span></Link
                                            >
                                        </Button>
                                        <ConfirmAction
                                            title="Delete calendar entry"
                                            :description="`“${e.title}” (${dateRange(e)}) will be removed from the calendar.`"
                                            confirm-label="Delete"
                                            @confirm="
                                                (done) => destroy(e.id, done)
                                            "
                                        >
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                class="text-destructive"
                                                >Delete
                                                <span class="sr-only">{{
                                                    e.title
                                                }}</span></Button
                                            >
                                        </ConfirmAction>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <EmptyState
            v-else
            :icon="Calendar"
            :title="`No entries for ${year}`"
            description="Add the year's holidays, deadlines and events with New entry."
        />
    </div>
</template>
