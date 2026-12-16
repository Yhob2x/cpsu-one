<script setup lang="ts">
import { Deferred, Head, Link, router } from '@inertiajs/vue3';
import {
    AppWindowIcon as AppWindow,
    BellIcon as Bell,
    CalendarIcon as CalendarBlank,
    ChevronRightIcon as CaretRight,
    MenuDotsIcon as Ellipsis,
    SearchIcon as MagnifyingGlass,
    VerifiedIcon,
    IdCardIcon,
    MailIcon,
    MapPinIcon,
    MegaphoneIcon as Megaphone,
    OfficeIcon,
} from 'dafyn/vue';
import { computed, ref } from 'vue';
import AnnouncementCard from '@/components/AnnouncementCard.vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import EmptyState from '@/components/EmptyState.vue';
import HeroIllustration from '@/components/HeroIllustration.vue';
import NewsCarousel from '@/components/NewsCarousel.vue';
import ServiceShortcut from '@/components/ServiceShortcut.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { getInitials } from '@/composables/useInitials';
import { firstNameOf, humanize } from '@/lib/humanize';
import { categoryTint } from '@/lib/categoryTint';
import { systemIcon } from '@/lib/systemIcons';
import { systemLink } from '@/lib/systemLink';
import { dashboard } from '@/routes';
import type { AnnouncementSummary, NewsItem, SystemCard } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
        hideMobileHeader: true,
    },
});

const props = defineProps<{
    profile: {
        name: string;
        employee_number: string | null;
        position_title: string | null;
        campus: string | null;
        office: string | null;
        /** HRIS employee id; null for accounts not linked to HRIS. */
        hris_id: number | null;
        email: string;
    };
    /** Systems the employee may open, favorites first (server-filtered by access). */
    systems: SystemCard[];
    recent: SystemCard[];
    announcements: AnnouncementSummary[];
    stats: { systems: number; unread: number };
    /** Featured News from cpsu.edu.ph; deferred, so undefined on first paint. */
    news?: NewsItem[];
    newsArchive: string;
}>();

const now = new Date();
const hour = now.getHours();
const greeting =
    hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
// No year: it is today, and the room goes to the office name on narrow phones.
const today = now.toLocaleDateString(undefined, {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
});
// HRIS stores capitals; show names and units in normal case (display only, lib/humanize.ts).
const fullName = humanize(props.profile.name);
const firstName = firstNameOf(props.profile.name);
const office = humanize(props.profile.office);
const campus = humanize(props.profile.campus);
// Same initials as the top-bar avatar (first + last name).
const initials = getInitials(props.profile.name);
// Banner date in full ("Wednesday, December 16"); the phone strip keeps the short `today`.
const longToday = now.toLocaleDateString(undefined, {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
});
// Office and campus come from HRIS at sign-in; nothing is shown in their place when HRIS has none.
const noAssignment =
    'Office and campus are not on record yet. Contact your CPSU ONE administrator.';
const assignment = [office, campus].filter(Boolean).join(' · ');
// Banner details: only what HRIS supplied (stored at sign-in and by the hourly sync); empty ones are left out.
// The name is not repeated here: the banner heading already shows it.
const details = [
    { label: 'Office', value: office, icon: OfficeIcon },
    { label: 'Campus', value: campus, icon: MapPinIcon },
    {
        label: 'Employee ID',
        value: props.profile.hris_id?.toString() ?? '',
        icon: IdCardIcon,
        numeric: true,
    },
    { label: 'CPSU email', value: props.profile.email, icon: MailIcon },
].filter((d) => d.value);

const search = ref('');
const submitSearch = () =>
    router.get('/systems', { search: search.value.trim() || undefined });

// Short grid labels: long names fall back to the system code; the full name stays in the tooltip.
const label = (s: SystemCard) => (s.name.length <= 12 ? s.name : s.code);

// One row of 4: up to 3 starred systems + More (systems arrive favorites first).
const shortcuts = computed(() =>
    props.systems.filter((s) => s.is_favorite).slice(0, 3),
);

// "Your services": recently opened first, then the rest; tabs filter by system category.
const ordered = computed(() => {
    const recentIds = new Set(props.recent.map((s) => s.id));
    return [
        ...props.recent,
        ...props.systems.filter((s) => !recentIds.has(s.id)),
    ];
});
const categories = computed(() => [
    ...new Set(props.systems.map((s) => s.category ?? 'Other')),
]);
// Tabs only when there is more than one category to choose from.
const tabs = computed(() =>
    categories.value.length > 1 ? ['All', ...categories.value] : [],
);
const activeTab = ref('All');
const currentTab = computed(() =>
    tabs.value.includes(activeTab.value) ? activeTab.value : 'All',
);
const yourServices = computed(() =>
    ordered.value
        .filter(
            (s) =>
                currentTab.value === 'All' ||
                (s.category ?? 'Other') === currentTab.value,
        )
        .slice(0, 5),
);
</script>

<template>
    <Head title="Dashboard" />

    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-8 px-4 pt-2 pb-8 md:px-6 md:py-6"
    >
        <!-- Phone app header (from md up, the top bar takes over) -->
        <header
            class="sticky top-0 z-30 -mx-4 flex items-center justify-between gap-4 bg-background/95 px-4 py-2 pt-[max(0.5rem,env(safe-area-inset-top))] backdrop-blur md:hidden"
        >
            <div class="flex shrink-0 items-center">
                <Link
                    :href="dashboard()"
                    class="touch-target flex items-center gap-1.5 rounded-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    aria-label="CPSU ONE home"
                >
                    <AppLogoIcon class="size-8" alt="" />
                    <span
                        class="text-base font-extrabold tracking-tight whitespace-nowrap text-primary"
                    >
                        CPSU
                        <span
                            class="rounded-md bg-gold px-1 text-gold-foreground"
                            >ONE</span
                        >
                    </span>
                </Link>
            </div>
            <Link
                href="/announcements"
                class="relative flex size-11 items-center justify-center rounded-full text-primary transition-[background-color,scale] duration-150 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] active:bg-muted"
                :aria-label="`Updates, ${stats.unread} unread`"
            >
                <Bell class="size-6" variant="solid" aria-hidden="true" />
                <span
                    v-if="stats.unread"
                    class="absolute top-2 right-2 size-2.5 rounded-full bg-destructive ring-2 ring-background"
                    aria-hidden="true"
                />
            </Link>
        </header>

        <!-- Phone greeting below the header (desktop has the hero) -->
        <Link
            href="/settings/profile"
            class="-mt-4 flex items-center gap-4 rounded-2xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:hidden"
        >
            <Avatar class="size-12 shrink-0">
                <AvatarFallback
                    class="bg-primary text-base font-bold text-primary-foreground"
                >
                    {{ initials }}
                </AvatarFallback>
            </Avatar>
            <div class="min-w-0 leading-tight">
                <h1 class="truncate text-lg font-bold text-primary">
                    Mabuhay, {{ firstName }}
                </h1>
                <p class="truncate text-sm text-muted-foreground">
                    {{ greeting }}
                </p>
            </div>
        </Link>

        <!-- Desktop welcome banner. Only HRIS-sourced details (name, office, campus); see docs/20. -->
        <section
            aria-labelledby="welcome-heading"
            class="hidden overflow-hidden rounded-3xl bg-brand-soft md:block"
        >
            <div class="flex items-center gap-8 p-8">
                <Link
                    href="/settings/profile"
                    class="flex min-w-0 flex-1 items-center gap-6 rounded-2xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <Avatar
                        class="size-20 shrink-0 ring-2 ring-gold ring-offset-4 ring-offset-brand-soft"
                    >
                        <AvatarFallback
                            class="bg-primary text-2xl font-bold text-primary-foreground"
                        >
                            {{ initials }}
                        </AvatarFallback>
                    </Avatar>
                    <div class="min-w-0">
                        <p
                            class="flex items-center gap-2 text-sm font-medium text-muted-foreground tabular-nums"
                        >
                            <CalendarBlank class="size-4" aria-hidden="true" />
                            {{ longToday }}
                        </p>
                        <h1
                            id="welcome-heading"
                            class="mt-2 text-3xl leading-tight font-bold text-primary"
                        >
                            {{ greeting }}, {{ firstName }}
                        </h1>
                        <p
                            class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1"
                        >
                            <span class="text-base font-medium">{{
                                fullName
                            }}</span>
                            <span
                                v-if="profile.hris_id"
                                class="inline-flex items-center gap-1 rounded-full bg-background/70 px-2 py-0.5 text-xs font-semibold text-primary"
                            >
                                <VerifiedIcon
                                    class="size-3.5"
                                    variant="solid"
                                    aria-hidden="true"
                                />
                                Verified in HRIS
                            </span>
                        </p>
                    </div>
                </Link>
                <!-- Decorative, not official artwork. -->
                <HeroIllustration class="hidden w-48 shrink-0 lg:block" />
            </div>
            <!-- HRIS details as a labelled grid: 2 columns on tablets, 4 on desktops. -->
            <ul
                aria-label="Your details from HRIS"
                class="grid gap-x-8 gap-y-4 border-t border-primary/10 px-8 py-6 text-sm md:grid-cols-2 lg:grid-cols-4"
            >
                <li
                    v-for="d in details"
                    :key="d.label"
                    class="flex min-w-0 items-center gap-3"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-background/70 text-primary"
                        aria-hidden="true"
                    >
                        <component :is="d.icon" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs text-muted-foreground">
                            {{ d.label }}
                        </span>
                        <span
                            class="line-clamp-2 font-medium wrap-anywhere"
                            :class="{ 'tabular-nums': d.numeric }"
                        >
                            {{ d.value }}
                        </span>
                    </span>
                </li>
                <li
                    v-if="!assignment"
                    class="text-amber-800 md:col-span-2 lg:col-span-4 dark:text-amber-300"
                >
                    {{ noAssignment }}
                </li>
            </ul>
        </section>

        <!-- Context cluster: assignment, date (phones; desktop shows them in the welcome band), search -->
        <div class="flex flex-col gap-4">
            <div
                class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-2xl bg-muted/60 px-4 py-3 text-sm md:hidden"
            >
                <span
                    v-if="assignment"
                    class="line-clamp-2 min-w-40 flex-1 text-muted-foreground"
                >
                    {{ assignment }}
                </span>
                <span
                    v-else
                    class="line-clamp-2 min-w-40 flex-1 text-amber-800 dark:text-amber-300"
                >
                    {{ noAssignment }}
                </span>
                <span
                    class="flex shrink-0 items-center gap-1.5 font-medium tabular-nums"
                >
                    <CalendarBlank class="size-4" aria-hidden="true" />
                    {{ today }}
                </span>
            </div>

            <!-- Service search -->
            <form role="search" @submit.prevent="submitSearch">
                <label
                    class="flex h-14 items-center gap-4 rounded-2xl bg-background px-4 ring-1 ring-foreground/10 focus-within:ring-2 focus-within:ring-ring"
                >
                    <span class="sr-only">Search services</span>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search services like HRIS"
                        class="h-full min-w-0 flex-1 bg-transparent outline-none placeholder:text-muted-foreground"
                    />
                    <button
                        type="submit"
                        class="-mr-2 flex size-10 items-center justify-center rounded-full text-primary transition-[background-color,scale] duration-150 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:size-12"
                        aria-label="Search"
                    >
                        <MagnifyingGlass class="size-6" aria-hidden="true" />
                    </button>
                </label>
            </form>
        </div>

        <!-- Favorites: one row, up to 3 starred systems + More -->
        <section aria-labelledby="favorites-heading" class="space-y-4">
            <div class="flex items-center justify-between">
                <h2
                    id="favorites-heading"
                    class="text-lg font-semibold md:text-xl"
                >
                    Favorites
                </h2>
                <Link
                    href="/systems?favorites=1"
                    class="touch-target -my-2 py-2 text-sm font-semibold text-primary hover:underline"
                >
                    View all <span class="sr-only">favorites</span>
                </Link>
            </div>
            <p v-if="!shortcuts.length" class="text-sm text-muted-foreground">
                Tap the star on a service to pin it here.
            </p>
            <nav
                aria-label="Favorite services"
                class="stagger grid grid-cols-4 gap-x-2 md:max-w-xl"
            >
                <ServiceShortcut
                    v-for="s in shortcuts"
                    :key="s.id"
                    :label="label(s)"
                    :title="s.name"
                    :icon="systemIcon(s.icon)"
                    :tint="categoryTint(s.category)"
                    :href="systemLink(s).href"
                    :external="!systemLink(s).inApp"
                    :is-new="s.is_new"
                />
                <ServiceShortcut
                    label="More"
                    title="All services"
                    :icon="Ellipsis"
                    href="/systems"
                />
            </nav>
        </section>

        <!-- Your services, tabbed by category -->
        <section aria-labelledby="services-heading" class="space-y-4">
            <div class="flex items-center justify-between">
                <h2
                    id="services-heading"
                    class="text-lg font-semibold md:text-xl"
                >
                    Your services
                </h2>
                <Link
                    href="/systems"
                    class="touch-target -my-2 py-2 text-sm font-semibold text-primary hover:underline"
                >
                    View all <span class="sr-only">services</span>
                </Link>
            </div>
            <!-- Filter buttons, not ARIA tabs: they filter one list and have no tab panels or arrow-key model. -->
            <div
                v-if="tabs.length > 1"
                role="group"
                aria-label="Filter services by category"
                class="-mx-4 flex [scrollbar-width:none] overflow-x-auto border-b px-4 md:mx-0 md:px-0 [&::-webkit-scrollbar]:hidden"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab"
                    type="button"
                    :aria-pressed="tab === currentTab"
                    class="-mb-px min-h-12 shrink-0 border-b-2 px-4 text-sm font-semibold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                    :class="
                        tab === currentTab
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = tab"
                >
                    {{ tab }}
                </button>
            </div>
            <ul v-if="yourServices.length" class="grid gap-4 lg:grid-cols-2">
                <li v-for="s in yourServices" :key="s.id" class="min-w-0">
                    <component
                        :is="
                            !systemLink(s).href
                                ? 'div'
                                : systemLink(s).inApp
                                  ? Link
                                  : 'a'
                        "
                        :href="systemLink(s).href"
                        :target="
                            systemLink(s).href && !systemLink(s).inApp
                                ? '_blank'
                                : undefined
                        "
                        :rel="
                            systemLink(s).href && !systemLink(s).inApp
                                ? 'noopener noreferrer'
                                : undefined
                        "
                        :aria-disabled="systemLink(s).href ? undefined : 'true'"
                        class="flex min-h-20 items-center gap-4 rounded-2xl bg-muted/60 p-4 transition-[background-color,scale] duration-150 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :class="
                            systemLink(s).href
                                ? 'hover:bg-muted active:scale-[0.98]'
                                : 'opacity-60'
                        "
                    >
                        <span
                            class="flex size-12 shrink-0 items-center justify-center rounded-full"
                            :class="categoryTint(s.category)"
                        >
                            <component
                                :is="systemIcon(s.icon)"
                                class="size-6"
                                aria-hidden="true"
                            />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="line-clamp-2 font-semibold">
                                {{ s.name }}
                            </span>
                            <span
                                class="line-clamp-2 text-sm text-muted-foreground"
                            >
                                {{
                                    s.status === 'active'
                                        ? s.description || s.category
                                        : 'Under maintenance'
                                }}
                            </span>
                        </span>
                        <CaretRight
                            v-if="systemLink(s).href"
                            class="size-5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span
                            v-if="systemLink(s).href && !systemLink(s).inApp"
                            class="sr-only"
                            >(opens in a new tab)</span
                        >
                    </component>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="AppWindow"
                title="No services assigned yet"
                description="Systems you are authorized to use will appear here."
            />
        </section>

        <section aria-labelledby="announcements-heading" class="space-y-4">
            <div class="flex items-center justify-between">
                <h2
                    id="announcements-heading"
                    class="text-lg font-semibold md:text-xl"
                >
                    Updates
                </h2>
                <Link
                    href="/announcements"
                    class="touch-target -my-2 py-2 text-sm font-semibold text-primary hover:underline"
                >
                    View all
                </Link>
            </div>
            <div
                v-if="announcements.length"
                class="stagger grid grid-cols-1 gap-4"
            >
                <AnnouncementCard
                    v-for="a in announcements"
                    :key="a.id"
                    :announcement="a"
                />
            </div>
            <EmptyState
                v-else
                :icon="Megaphone"
                title="No announcements"
                description="There are no current announcements for your campus or office."
            />
        </section>
        <!-- Featured News from cpsu.edu.ph (deferred: never blocks the page), after the employee's own services and updates -->
        <Deferred data="news">
            <template #fallback>
                <!-- Same shape as the loaded section (heading line + banner), so nothing below moves when it arrives. -->
                <div class="space-y-4" aria-hidden="true">
                    <div class="h-7 w-52 shimmer rounded-md bg-muted" />
                    <div
                        class="aspect-[16/9] shimmer rounded-3xl bg-muted md:aspect-[21/9] lg:aspect-[4/1]"
                    />
                </div>
            </template>
            <!-- Fades in over its placeholder instead of popping (@starting-style, no JS). -->
            <section
                v-if="news?.length"
                aria-labelledby="news-heading"
                class="space-y-4 transition-opacity duration-200 starting:opacity-0"
            >
                <div class="flex items-center justify-between">
                    <h2
                        id="news-heading"
                        class="text-lg font-semibold md:text-xl"
                    >
                        Featured CPSU News
                    </h2>
                    <a
                        :href="newsArchive"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="touch-target -my-2 py-2 text-sm font-semibold text-primary hover:underline"
                    >
                        View all
                        <span class="sr-only">news (opens in a new tab)</span>
                    </a>
                </div>
                <NewsCarousel :items="news" />
            </section>
        </Deferred>
    </div>
</template>
