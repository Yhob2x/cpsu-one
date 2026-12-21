<script setup lang="ts">
import { appUrl } from '@/lib/url';
import {
    Deferred,
    Head,
    Link,
    router,
    usePage,
    usePoll,
} from '@inertiajs/vue3';
import {
    AppWindowIcon as AppWindow,
    BellIcon as Bell,
    MoonIcon as Moon,
    SunIcon as Sun,
    SunriseIcon as Sunrise,
    MenuDotsIcon as Ellipsis,
    SearchIcon as MagnifyingGlass,
    VerifiedIcon,
    IdCardIcon,
    MailIcon,
    MapPinIcon,
    OfficeIcon,
    MegaphoneIcon as Megaphone,
    QrCodeIcon as QrCode,
} from 'dafyn/vue';
import { computed, ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import EmployeeQrDialog from '@/components/EmployeeQrDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import HrisAnnouncementCard from '@/components/HrisAnnouncementCard.vue';
import type { HrisAnnouncement } from '@/components/HrisAnnouncementCard.vue';
import CalendarOfActivities from '@/components/CalendarOfActivities.vue';
import NewsCarousel from '@/components/NewsCarousel.vue';
import type { CalendarEntry } from '@/lib/calendarCategories';
import ServiceShortcut from '@/components/ServiceShortcut.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Skeleton } from '@/components/ui/skeleton';
import { getInitials } from '@/composables/useInitials';
import { firstNameOf, humanize } from '@/lib/humanize';
import { systemIcon } from '@/lib/systemIcons';
import { systemLink } from '@/lib/systemLink';
import { dashboard } from '@/routes';
import type { NewsItem, SystemCard } from '@/types';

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
    /** Current HRIS announcements (all campuses + the employee's); deferred, so undefined on first paint. */
    hris?: HrisAnnouncement[];
    /** HRIS announcements with a higher id are new to the employee (not yet seen on Updates). */
    hrisSeen: number;
    stats: { systems: number; unread: number };
    /** Featured News from cpsu.edu.ph; deferred, so undefined on first paint. */
    news?: NewsItem[];
    newsArchive: string;
    /** Calendar of activities, this year and the next. */
    calendar: CalendarEntry[];
    /** Today's shared verse (Asia/Manila), from the local BSB; null until the Bible is imported. */
    verse: {
        text: string;
        reference: string;
        translation: string;
    } | null;
}>();

const now = new Date();
const hour = now.getHours();
const greeting =
    hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
// Small time-of-day mark beside the greeting.
const dayIcon = hour < 6 || hour >= 18 ? Moon : hour < 12 ? Sunrise : Sun;
const today = now.toLocaleDateString(undefined, {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
});
// HRIS stores capitals; show names and units in normal case (display only, lib/humanize.ts).
const firstName = firstNameOf(props.profile.name);
// Office and campus come from HRIS at sign-in; full details (ID, email) live on the profile page.
const assignment = [
    humanize(props.profile.office),
    humanize(props.profile.campus),
]
    .filter(Boolean)
    .join(' · ');
const noAssignment =
    'Office and campus are not on record yet. Contact your CPSU ONE administrator.';
// HRIS details for the welcome card (tablets and up); only what HRIS supplied, empty ones are left out.
// No Position: the HRIS API sends none (docs/cpsu-hris-data.md), so the stored position_title is never kept current.
const details = [
    {
        label: 'Office',
        value: humanize(props.profile.office),
        icon: OfficeIcon,
    },
    {
        label: 'Campus',
        value: humanize(props.profile.campus),
        icon: MapPinIcon,
    },
    {
        label: 'Employee ID',
        value: props.profile.hris_id?.toString() ?? '',
        icon: IdCardIcon,
        numeric: true,
    },
    { label: 'CPSU email', value: props.profile.email, icon: MailIcon },
].filter((d) => d.value);
// Same initials and HRIS photo as the top-bar avatar; the initials show until the photo loads, or when there is none.
const initials = getInitials(props.profile.name);
const page = usePage();
const avatar = computed(() => page.props.auth.user?.avatar);
const qrOpen = ref(false);

// HRIS announcements change in HRIS: reload just them every minute (the server caches HRIS for a minute too).
usePoll(60_000, { only: ['hris', 'hrisSeen'] });

// The bell counts new HRIS announcements plus unread CPSU ONE announcements.
const newUpdates = computed(
    () =>
        props.stats.unread +
        (props.hris ?? []).filter((a) => a.id > props.hrisSeen).length,
);

const search = ref('');
const submitSearch = () =>
    router.get(appUrl('/systems'), {
        search: search.value.trim() || undefined,
    });

// Short grid labels: long names fall back to the system code; the full name stays in the tooltip.
const label = (s: SystemCard) => (s.name.length <= 12 ? s.name : s.code);

// eGovPH-style icon grid, the page's one list of services: starred first, then recently opened, then the rest.
// 7 + More = two rows of 4 on phones, one row of 8 on desktops; the full list is on /systems.
const services = computed(() => {
    const recentIds = new Set(props.recent.map((s) => s.id));
    const rank = (s: SystemCard) =>
        s.is_favorite ? 0 : recentIds.has(s.id) ? 1 : 2;
    return [...props.systems].sort((a, b) => rank(a) - rank(b)).slice(0, 7);
});
// "More" only when the grid had to leave systems out; otherwise it repeats "View all".
const hasMore = computed(() => props.systems.length > services.value.length);
</script>

<template>
    <Head title="Dashboard" />

    <!-- Narrow, single column with wide gaps: one thing at a time, like the eGovPH app. -->
    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-8 px-4 pt-2 pb-8 md:gap-12 md:px-6 md:py-8"
    >
        <!-- Phone app header (from md up, the top bar takes over) -->
        <header
            class="sticky top-0 z-30 -mx-4 -mb-4 flex items-center justify-between gap-4 bg-background/95 px-4 py-2 pt-[max(0.5rem,env(safe-area-inset-top))] backdrop-blur md:hidden"
        >
            <Link
                :href="dashboard()"
                class="touch-target flex items-center gap-2 rounded-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                aria-label="CPSU ONE home"
            >
                <!-- Same wordmark as the sign-in page (AuthSimpleLayout), scaled to the header. -->
                <AppLogoIcon class="size-8" alt="" />
                <span class="h-6 w-px bg-border" aria-hidden="true" />
                <span
                    class="text-lg font-extrabold tracking-tight whitespace-nowrap"
                    aria-hidden="true"
                >
                    CPSU
                    <span class="relative text-primary">
                        ONE
                        <span
                            class="absolute -top-0.5 -right-1 h-0.5 w-2.5 -skew-x-12 rounded-sm bg-gold"
                        />
                    </span>
                </span>
            </Link>
            <Link
                :href="appUrl('/announcements')"
                class="relative flex size-11 items-center justify-center rounded-full text-primary transition-[background-color,scale] duration-150 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] active:bg-muted"
                :aria-label="`Updates, ${newUpdates} new`"
            >
                <Bell class="size-6" variant="solid" aria-hidden="true" />
                <span
                    v-if="newUpdates"
                    class="absolute top-0 right-0 flex h-5 min-w-5 items-center justify-center rounded-full bg-destructive px-1 text-2xs font-semibold text-white tabular-nums ring-2 ring-background"
                    aria-hidden="true"
                >
                    {{ newUpdates > 9 ? '9+' : newUpdates }}
                </span>
            </Link>
        </header>

        <!-- Welcome card. Green gradient like HRIS, a warm gold glow, a leaf pattern and a gold edge give it its character. -->
        <section
            aria-labelledby="welcome-heading"
            class="relative isolate overflow-hidden rounded-3xl bg-linear-to-br from-primary to-topbar p-5 pb-6 text-primary-foreground md:p-10 md:pb-11 dark:from-brand-soft dark:to-topbar dark:text-foreground"
        >
            <!-- Warm light from the top right -->
            <span
                class="absolute -top-32 -right-24 -z-10 size-96 rounded-full bg-gold/10 blur-3xl md:bg-gold/20"
                aria-hidden="true"
            />
            <!-- Decorative leaves (a nod to the HRIS banner); not official artwork -->
            <svg
                class="absolute -right-10 -bottom-16 -z-10 w-72 text-primary-foreground opacity-[0.07] md:w-[28rem]"
                viewBox="0 0 200 200"
                fill="currentColor"
                aria-hidden="true"
                focusable="false"
            >
                <g
                    v-for="(leaf, i) in [
                        [100, 100, 0, 1],
                        [100, 100, 45, 0.85],
                        [100, 100, -45, 0.85],
                        [100, 100, 90, 0.7],
                        [100, 100, -90, 0.7],
                        [150, 150, 20, 0.6],
                        [55, 160, -30, 0.55],
                    ]"
                    :key="i"
                    :transform="`translate(${leaf[0]} ${leaf[1]}) rotate(${leaf[2]}) scale(${leaf[3]})`"
                >
                    <path
                        d="M0 0 C 26 -22 26 -70 0 -96 C -26 -70 -26 -22 0 0 Z"
                    />
                </g>
            </svg>
            <!-- Employee QR, top right (tablets and up; phones reach My QR through the bottom bar's Scan button). -->
            <button
                type="button"
                class="absolute top-4 right-4 z-10 hidden items-center gap-2 rounded-full bg-white/15 px-4 py-2 text-sm font-semibold backdrop-blur transition-[background-color,scale] duration-150 hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-gold focus-visible:outline-none active:scale-[0.96] md:top-6 md:right-6 md:flex"
                aria-haspopup="dialog"
                @click="qrOpen = true"
            >
                <QrCode class="size-5" variant="solid" aria-hidden="true" />
                My QR code
            </button>
            <EmployeeQrDialog v-model:open="qrOpen" />
            <!-- Gold edge along the bottom -->
            <span
                class="absolute inset-x-0 bottom-0 h-1.5 bg-linear-to-r from-gold via-gold/70 to-transparent"
                aria-hidden="true"
            />

            <!-- Greeting on top; HRIS details as one row along the bottom (tablets and up; phones keep the office line). -->
            <Link
                :href="appUrl('/settings/profile')"
                class="flex items-center gap-4 rounded-2xl focus-visible:ring-2 focus-visible:ring-gold focus-visible:outline-none md:mr-44 md:gap-5"
            >
                <Avatar
                    class="size-12 shrink-0 ring-2 ring-gold ring-offset-2 ring-offset-primary md:size-16 dark:ring-offset-brand-soft"
                >
                    <AvatarImage
                        v-if="avatar"
                        :src="avatar"
                        alt=""
                        class="object-cover"
                    />
                    <AvatarFallback
                        class="bg-gold text-base font-bold text-gold-foreground md:text-xl"
                    >
                        {{ initials }}
                    </AvatarFallback>
                </Avatar>
                <div class="min-w-0">
                    <p
                        class="flex items-center gap-1.5 text-xs font-medium tracking-wide opacity-85 md:text-sm"
                    >
                        <component
                            :is="dayIcon"
                            class="size-4 text-gold"
                            variant="solid"
                            aria-hidden="true"
                        />
                        <!-- Phones: date only, so the line never wraps. -->
                        <span class="hidden whitespace-nowrap sm:inline"
                            >{{ greeting }}
                            <span class="opacity-60" aria-hidden="true"
                                >·</span
                            ></span
                        >
                        <span class="whitespace-nowrap">{{ today }}</span>
                    </p>
                    <!-- "Mabuhay" (welcome) on every screen; the name in gold is the card's accent. -->
                    <h1
                        id="welcome-heading"
                        class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-2xl leading-tight font-extrabold tracking-tight md:text-4xl"
                    >
                        <span
                            >Mabuhay,
                            <span class="text-gold">{{ firstName }}</span></span
                        >
                        <VerifiedIcon
                            v-if="profile.hris_id"
                            class="size-5 text-gold md:size-6"
                            variant="solid"
                            role="img"
                            aria-label="Verified in HRIS"
                        />
                    </h1>
                    <!-- Phones only: tablets and up show office and campus in the details panel. -->
                    <p
                        class="mt-1 line-clamp-2 text-sm opacity-80"
                        :class="{ 'md:hidden': assignment }"
                    >
                        {{ assignment || noAssignment }}
                    </p>
                </div>
            </Link>

            <ul
                v-if="details.length"
                aria-label="Your details from HRIS"
                class="mt-8 hidden gap-x-6 gap-y-5 border-t border-primary-foreground/15 pt-6 text-sm md:grid md:grid-cols-2 lg:auto-cols-fr lg:grid-flow-col lg:grid-cols-none lg:gap-0 lg:divide-x lg:divide-primary-foreground/15"
            >
                <li
                    v-for="d in details"
                    :key="d.label"
                    class="min-w-0 lg:px-6 lg:first:pl-0 lg:last:pr-0"
                >
                    <span
                        class="flex items-center gap-1.5 text-xs font-medium tracking-wide uppercase opacity-70"
                    >
                        <component
                            :is="d.icon"
                            class="size-3.5"
                            aria-hidden="true"
                        />
                        {{ d.label }}
                    </span>
                    <span
                        class="mt-1 line-clamp-2 font-semibold wrap-anywhere"
                        :class="{ 'tabular-nums': d.numeric }"
                        :title="d.value"
                        >{{ d.value }}</span
                    >
                </li>
            </ul>
        </section>

        <!-- Services: round icons, the eGovPH home-screen grid -->
        <section aria-labelledby="services-heading" class="space-y-6">
            <!-- Today's verse: the same for everyone (Asia/Manila), from the local BSB; hidden until imported. -->
            <figure v-if="verse" class="max-w-3xl space-y-2">
                <blockquote
                    class="text-base leading-relaxed text-pretty italic md:text-lg"
                >
                    “{{ verse.text }}”
                </blockquote>
                <figcaption class="text-sm text-muted-foreground">
                    <cite class="font-semibold text-primary not-italic">{{
                        verse.reference
                    }}</cite>
                    · {{ verse.translation }}
                </figcaption>
            </figure>
            <!-- Heading, search and View all on one row; on phones the search drops to its own full-width line. -->
            <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                <h2
                    id="services-heading"
                    class="mr-auto text-lg font-semibold md:text-xl"
                >
                    Services
                </h2>
                <form
                    role="search"
                    class="order-last w-full sm:order-none sm:w-80"
                    @submit.prevent="submitSearch"
                >
                    <label
                        class="flex h-12 items-center gap-2 rounded-full bg-muted/60 px-4 focus-within:ring-2 focus-within:ring-ring"
                    >
                        <MagnifyingGlass
                            class="size-5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="sr-only">Search services</span>
                        <input
                            v-model="search"
                            type="search"
                            enterkeyhint="search"
                            placeholder="Search services"
                            class="h-full min-w-0 flex-1 bg-transparent text-base outline-none placeholder:text-muted-foreground md:text-sm"
                        />
                    </label>
                </form>
                <Link
                    :href="appUrl('/systems')"
                    class="touch-target -my-2 py-2 text-sm font-semibold text-primary hover:underline"
                >
                    View all <span class="sr-only">services</span>
                </Link>
            </div>
            <nav
                v-if="services.length"
                aria-label="Your services"
                class="stagger grid grid-cols-4 gap-x-2 gap-y-6 md:grid-cols-8"
            >
                <ServiceShortcut
                    v-for="s in services"
                    :key="s.id"
                    :label="label(s)"
                    :title="s.name"
                    :icon="systemIcon(s.icon)"
                    :href="systemLink(s).href"
                    :external="!systemLink(s).inApp"
                    :is-new="s.is_new"
                />
                <ServiceShortcut
                    v-if="hasMore"
                    label="More"
                    title="All services"
                    :icon="Ellipsis"
                    :href="appUrl('/systems')"
                />
            </nav>
            <EmptyState
                v-else
                :icon="AppWindow"
                title="No services assigned yet"
                description="Systems you may use appear here once they are assigned to you. Ask your CPSU ONE administrator if you need access."
            />
        </section>

        <!-- Updates -->
        <section aria-labelledby="announcements-heading" class="space-y-6">
            <div class="flex items-center justify-between">
                <h2
                    id="announcements-heading"
                    class="flex items-center gap-2 text-lg font-semibold md:text-xl"
                >
                    Updates
                </h2>
                <Link
                    :href="appUrl('/announcements')"
                    class="touch-target -my-2 py-2 text-sm font-semibold text-primary hover:underline"
                >
                    View all <span class="sr-only">updates</span>
                </Link>
            </div>
            <Deferred data="hris">
                <template #fallback>
                    <Skeleton class="h-24 rounded-2xl" />
                </template>
                <div
                    v-if="hris?.length"
                    class="stagger grid gap-4 md:grid-cols-2"
                >
                    <HrisAnnouncementCard
                        v-for="a in hris"
                        :key="a.id"
                        :announcement="a"
                    />
                </div>
                <EmptyState
                    v-else
                    :icon="Megaphone"
                    title="No announcements"
                    description="There are no current HRIS announcements for your campus."
                />
            </Deferred>
        </section>

        <!-- Featured News from cpsu.edu.ph (deferred: never blocks the page), last -->
        <Deferred data="news">
            <template #fallback>
                <!-- Same shape as the loaded section (heading line + banner), so nothing below moves when it arrives. -->
                <div class="space-y-6" aria-hidden="true">
                    <div class="h-7 w-52 shimmer rounded-md bg-muted" />
                    <!-- Same card row as NewsCarousel: 1 (+ peek) / 2 / 3 cards -->
                    <div class="flex gap-4 overflow-hidden">
                        <div
                            v-for="n in 3"
                            :key="n"
                            class="aspect-[4/3] shrink-0 basis-[82%] shimmer rounded-2xl bg-muted sm:basis-[calc((100%-1rem)/2)] lg:basis-[calc((100%-2rem)/3)]"
                        />
                    </div>
                </div>
            </template>
            <!-- Fades in over its placeholder instead of popping (@starting-style, no JS). -->
            <section
                v-if="news?.length"
                aria-labelledby="news-heading"
                class="space-y-6 transition-opacity duration-200 starting:opacity-0"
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

        <!-- Calendar of activities (Admin → Calendar), below the news -->
        <CalendarOfActivities :events="calendar" />
    </div>
</template>
