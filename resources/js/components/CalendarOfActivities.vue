<script setup lang="ts">
import {
    CalendarIcon as Calendar,
    ChevronLeftIcon as ChevronLeft,
    ChevronRightIcon as ChevronRight,
} from 'dafyn/vue';
import { computed, ref } from 'vue';
import type { CalendarEntry } from '@/lib/calendarCategories';
import {
    calendarCategories,
    dateRange,
    localDate,
} from '@/lib/calendarCategories';

const props = defineProps<{ events: CalendarEntry[] }>();

const pad = (n: number) => String(n).padStart(2, '0');
const iso = (d: Date) =>
    `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const todayIso = iso(new Date());

// The month shown; starts at this month.
const shown = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1));
// A picked day narrows the list to that day; null lists the whole month.
const picked = ref<string | null>(null);
// A picked category narrows both the grid and the list.
const only = ref<string | null>(null);

const move = (by: number) => {
    shown.value = new Date(
        shown.value.getFullYear(),
        shown.value.getMonth() + by,
        1,
    );
    picked.value = null;
};
const goToday = () => {
    shown.value = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
    picked.value = todayIso;
};

const monthName = computed(() =>
    shown.value.toLocaleDateString(undefined, { month: 'long' }),
);
const monthLabel = computed(
    () => `${monthName.value} ${shown.value.getFullYear()}`,
);
const monthStart = computed(() => iso(shown.value));
const monthEnd = computed(() =>
    iso(new Date(shown.value.getFullYear(), shown.value.getMonth() + 1, 0)),
);

// Y-m-d strings compare correctly as text.
const covers = (e: CalendarEntry, from: string, to: string) =>
    e.start <= to && (e.end ?? e.start) >= from;

const inMonth = computed(() =>
    props.events.filter(
        (e) =>
            (!only.value || e.category === only.value) &&
            covers(e, monthStart.value, monthEnd.value),
    ),
);
const listed = computed(() =>
    picked.value
        ? inMonth.value.filter((e) => covers(e, picked.value!, picked.value!))
        : inMonth.value,
);

// Leading blanks, then one cell per day with the categories that fall on it.
const cells = computed(() => {
    const first = shown.value;
    const days = new Date(
        first.getFullYear(),
        first.getMonth() + 1,
        0,
    ).getDate();
    const out: (null | {
        day: number;
        iso: string;
        cats: string[];
        weekend: boolean;
    })[] = Array(first.getDay()).fill(null);
    for (let day = 1; day <= days; day++) {
        const date = new Date(first.getFullYear(), first.getMonth(), day);
        const d = iso(date);
        const cats = [
            ...new Set(
                inMonth.value
                    .filter((e) => covers(e, d, d))
                    .map((e) => e.category),
            ),
        ];
        out.push({
            day,
            iso: d,
            cats,
            weekend: date.getDay() === 0 || date.getDay() === 6,
        });
    }
    return out;
});

// Days off are tinted in the grid, so they stand out without reading dots.
const cellTint = (cats: string[]) =>
    cats.includes('holiday')
        ? calendarCategories.holiday.pill
        : cats.includes('special')
          ? calendarCategories.special.pill
          : '';

const dayLabel = (d: string) =>
    localDate(d).toLocaleDateString(undefined, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
    });
const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const DAY = 86_400_000;
const daysFromToday = (d: string) =>
    Math.round((localDate(d).getTime() - localDate(todayIso).getTime()) / DAY);

// "Today", "Tomorrow", "In 5 days"; null once it is over.
const when = (e: CalendarEntry) => {
    if (covers(e, todayIso, todayIso)) return 'Today';
    const n = daysFromToday(e.start);
    if (n < 0) return null;
    return n === 1 ? 'Tomorrow' : `In ${n} days`;
};
const isPast = (e: CalendarEntry) => (e.end ?? e.start) < todayIso;
const length = (e: CalendarEntry) =>
    e.end && e.end !== e.start
        ? `${daysFromToday(e.end) - daysFromToday(e.start) + 1} days`
        : null;
const tile = (d: string) => {
    const date = localDate(d);
    return {
        weekday: date.toLocaleDateString(undefined, { weekday: 'short' }),
        day: date.getDate(),
    };
};
</script>

<template>
    <section aria-labelledby="calendar-heading" class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2
                    id="calendar-heading"
                    class="text-lg font-semibold md:text-xl"
                >
                    Calendar of activities
                </h2>
                <p class="text-sm text-muted-foreground">
                    University holidays, schedules and deadlines for the year.
                </p>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]">
            <!-- Month grid -->
            <div class="rounded-2xl bg-muted/60 p-3 md:p-4">
                <div class="mb-2 flex items-center gap-1 pl-2">
                    <p
                        class="mr-auto text-base font-semibold"
                        aria-live="polite"
                    >
                        {{ monthName }}
                        <span class="font-normal text-muted-foreground">{{
                            shown.getFullYear()
                        }}</span>
                    </p>
                    <button
                        type="button"
                        class="min-h-10 rounded-full px-3 text-sm font-semibold text-primary transition hover:bg-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96]"
                        @click="goToday"
                    >
                        Today
                    </button>
                    <button
                        type="button"
                        class="flex size-10 items-center justify-center rounded-full text-muted-foreground transition hover:bg-background hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96]"
                        aria-label="Previous month"
                        @click="move(-1)"
                    >
                        <ChevronLeft class="size-5" aria-hidden="true" />
                    </button>
                    <button
                        type="button"
                        class="flex size-10 items-center justify-center rounded-full text-muted-foreground transition hover:bg-background hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96]"
                        aria-label="Next month"
                        @click="move(1)"
                    >
                        <ChevronRight class="size-5" aria-hidden="true" />
                    </button>
                </div>

                <div
                    class="grid grid-cols-7 pb-1 text-center text-[0.6875rem] font-semibold tracking-wide text-muted-foreground uppercase"
                    aria-hidden="true"
                >
                    <span v-for="w in WEEKDAYS" :key="w" class="py-1">{{
                        w
                    }}</span>
                </div>
                <div class="grid grid-cols-7 gap-1">
                    <template v-for="(c, i) in cells" :key="i">
                        <span v-if="!c" aria-hidden="true" />
                        <button
                            v-else
                            type="button"
                            class="relative flex h-12 flex-col items-center justify-center gap-1 rounded-xl text-sm tabular-nums transition focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96]"
                            :class="[
                                picked === c.iso
                                    ? 'bg-primary font-semibold text-primary-foreground'
                                    : cellTint(c.cats) || 'hover:bg-background',
                                picked !== c.iso && cellTint(c.cats)
                                    ? 'font-semibold hover:brightness-95'
                                    : '',
                                picked !== c.iso &&
                                !cellTint(c.cats) &&
                                c.weekend
                                    ? 'text-muted-foreground'
                                    : '',
                                c.iso === todayIso && picked !== c.iso
                                    ? 'font-bold ring-2 ring-primary ring-inset'
                                    : '',
                            ]"
                            :aria-pressed="picked === c.iso"
                            :aria-label="`${dayLabel(c.iso)}${c.iso === todayIso ? ', today' : ''}${c.cats.length ? ', has activities' : ''}`"
                            @click="picked = picked === c.iso ? null : c.iso"
                        >
                            {{ c.day }}
                            <span class="flex h-1.5 gap-0.5" aria-hidden="true">
                                <span
                                    v-for="cat in c.cats.slice(0, 3)"
                                    :key="cat"
                                    class="size-1.5 rounded-full"
                                    :class="
                                        picked === c.iso
                                            ? 'bg-primary-foreground'
                                            : calendarCategories[cat]?.dot
                                    "
                                />
                            </span>
                        </button>
                    </template>
                </div>

                <!-- Legend that doubles as a filter -->
                <div
                    class="mt-3 flex flex-wrap gap-1.5 border-t border-border/60 pt-3"
                    role="group"
                    aria-label="Show only one kind of activity"
                >
                    <button
                        v-for="(c, key) in calendarCategories"
                        :key="key"
                        type="button"
                        class="flex min-h-8 items-center gap-1.5 rounded-full px-2.5 text-xs font-medium transition focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:min-h-10"
                        :class="
                            only === key
                                ? c.pill
                                : 'text-muted-foreground hover:bg-background hover:text-foreground'
                        "
                        :aria-pressed="only === key"
                        @click="only = only === key ? null : key"
                    >
                        <span
                            class="size-2 rounded-full"
                            :class="c.dot"
                            aria-hidden="true"
                        />
                        {{ c.label }}
                    </button>
                </div>
            </div>

            <!-- Activities of the month, or of the picked day -->
            <div class="flex min-w-0 flex-col gap-2">
                <div
                    class="flex min-h-10 items-center justify-between gap-2 px-1"
                >
                    <p class="text-sm font-semibold">
                        {{ picked ? dayLabel(picked) : monthLabel }}
                        <span class="font-normal text-muted-foreground">
                            · {{ listed.length }}
                            {{
                                listed.length === 1 ? 'activity' : 'activities'
                            }}
                        </span>
                    </p>
                    <button
                        v-if="picked || only"
                        type="button"
                        class="min-h-10 rounded-full px-3 text-sm font-medium text-primary hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96]"
                        @click="
                            picked = null;
                            only = null;
                        "
                    >
                        Show all
                    </button>
                </div>
                <ul
                    v-if="listed.length"
                    class="flex max-h-[30rem] flex-col gap-2 overflow-y-auto pr-1"
                >
                    <li
                        v-for="e in listed"
                        :key="e.id"
                        class="flex items-center gap-3 rounded-2xl bg-muted/60 p-2.5 pr-3 transition-opacity"
                        :class="isPast(e) ? 'opacity-60' : ''"
                    >
                        <div
                            class="flex size-12 shrink-0 flex-col items-center justify-center rounded-xl leading-none"
                            :class="calendarCategories[e.category]?.pill"
                            aria-hidden="true"
                        >
                            <span
                                class="text-[0.625rem] font-semibold uppercase"
                                >{{ tile(e.start).weekday }}</span
                            >
                            <span
                                class="mt-0.5 text-lg font-bold tabular-nums"
                                >{{ tile(e.start).day }}</span
                            >
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm leading-snug font-medium">
                                {{ e.title }}
                            </p>
                            <p
                                class="mt-1 flex flex-wrap items-center gap-x-1.5 text-xs text-muted-foreground"
                            >
                                <span class="tabular-nums">{{
                                    dateRange(e)
                                }}</span>
                                <template v-if="length(e)">
                                    <span aria-hidden="true">·</span>
                                    <span>{{ length(e) }}</span>
                                </template>
                                <span aria-hidden="true">·</span>
                                <span>{{
                                    calendarCategories[e.category]?.label ??
                                    e.category
                                }}</span>
                            </p>
                        </div>
                        <span
                            v-if="when(e)"
                            class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold"
                            :class="
                                when(e) === 'Today'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-background text-foreground'
                            "
                            >{{ when(e) }}</span
                        >
                        <span v-else class="sr-only">Done</span>
                    </li>
                </ul>
                <div
                    v-else
                    class="flex flex-1 flex-col items-center justify-center gap-2 rounded-2xl bg-muted/60 p-8 text-center text-sm text-muted-foreground"
                >
                    <Calendar class="size-6" aria-hidden="true" />
                    {{
                        picked
                            ? 'No activities on this day.'
                            : 'No activities this month.'
                    }}
                </div>
            </div>
        </div>
    </section>
</template>
