<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeftIcon as ArrowLeft,
    ExternalLinkIcon as ArrowSquareOut,
    CloseIcon as X,
} from 'dafyn/vue';
import { useSessionStorage } from '@vueuse/core';
import { computed, reactive, ref, watch } from 'vue';
import { Skeleton } from '@/components/ui/skeleton';
import { systemIcon } from '@/lib/systemIcons';
import type { SystemCard } from '@/types';

const props = defineProps<{ system: SystemCard }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Services', href: appUrl('/systems') }],
    },
});

type Tab = Pick<SystemCard, 'id' | 'name' | 'code' | 'icon'>;

// Open systems for this window; only display data, access is checked again on every launch.
const tabs = useSessionStorage<Tab[]>('cpsu-one:open-systems', []);
if (!tabs.value.some((t) => t.id === props.system.id)) {
    const { id, name, code, icon } = props.system;
    tabs.value = [...tabs.value, { id, name, code, icon }];
}

const activeId = ref(props.system.id);
// The address follows the selected tab (client-side, no reload), so refresh, bookmark and share open that system.
watch(activeId, (id) =>
    router.replace({
        url: appUrl(`/systems/${id}/view`),
        preserveState: true,
        preserveScroll: true,
    }),
);
const active = computed(
    () => tabs.value.find((t) => t.id === activeId.value) ?? tabs.value[0],
);
// Arrow keys, Home and End move between tabs (WAI-ARIA tabs pattern, automatic activation).
const onTabKey = (e: KeyboardEvent) => {
    const i = tabs.value.findIndex((t) => t.id === active.value?.id);
    const last = tabs.value.length - 1;
    const next = {
        ArrowLeft: i <= 0 ? last : i - 1,
        ArrowRight: i >= last ? 0 : i + 1,
        Home: 0,
        End: last,
    }[e.key];

    if (next === undefined) {
        return;
    }

    e.preventDefault();
    activeId.value = tabs.value[next].id;
    document.getElementById(`tab-${activeId.value}`)?.focus();
};

// A closing tab leaves the flow (absolute) so its neighbours can slide over; pin it where it was first.
const pinLeaving = (el: Element) => {
    const tab = el as HTMLElement;
    tab.style.left = `${tab.offsetLeft}px`;
    tab.style.top = `${tab.offsetTop}px`;
};

const loading = reactive<Record<number, boolean>>({});
// Line widths for the loading skeleton (unique, so they double as keys).
const skeletonRows = ['w-full', 'w-11/12', 'w-4/5', 'w-3/5'];
const launch = (id: number) => appUrl(`/systems/${id}/launch`);

const close = (id: number) => {
    const i = tabs.value.findIndex((t) => t.id === id);
    tabs.value = tabs.value.filter((t) => t.id !== id);

    if (!tabs.value.length) {
        router.visit(appUrl('/systems'));
    } else if (activeId.value === id) {
        activeId.value = tabs.value[Math.max(0, i - 1)].id;
    }
};
</script>

<template>
    <Head :title="active?.name ?? system.name" />
    <div class="flex flex-1 flex-col gap-2 p-2 md:p-4">
        <!-- Names the open system for screen readers; the selected tab shows it visually. -->
        <h1 class="sr-only">{{ active?.name ?? system.name }}</h1>
        <header class="flex items-center gap-2">
            <Link
                :href="appUrl('/systems')"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-full transition-[background-color,scale] duration-150 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:size-12"
                aria-label="Back to Services"
            >
                <ArrowLeft class="size-5" aria-hidden="true" />
            </Link>

            <!-- New tabs grow in, closed tabs fade out while the others slide into the gap. -->
            <TransitionGroup
                tag="div"
                enter-from-class="scale-[0.97] opacity-0"
                enter-active-class="duration-200"
                leave-active-class="absolute duration-150"
                leave-to-class="scale-95 opacity-0"
                move-class="duration-200"
                @before-leave="pinLeaving"
                role="tablist"
                aria-label="Open systems"
                class="relative flex min-w-0 flex-1 gap-1 overflow-x-auto"
            >
                <div
                    v-for="t in tabs"
                    :key="t.id"
                    class="group flex h-10 shrink-0 items-center rounded-full transition-[background-color,color,opacity,scale,translate]"
                    :class="
                        t.id === active?.id
                            ? 'bg-brand-soft text-primary'
                            : 'text-muted-foreground hover:bg-muted'
                    "
                >
                    <button
                        :id="`tab-${t.id}`"
                        type="button"
                        role="tab"
                        :aria-selected="t.id === active?.id"
                        :aria-controls="`panel-${t.id}`"
                        :tabindex="t.id === active?.id ? 0 : -1"
                        class="flex h-full max-w-48 items-center gap-2 rounded-full pr-1 pl-3 text-sm font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :title="t.name"
                        @click="activeId = t.id"
                        @keydown="onTabKey"
                    >
                        <component
                            :is="systemIcon(t.icon)"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="truncate sm:hidden">{{ t.code }}</span>
                        <span class="truncate max-sm:hidden">{{ t.name }}</span>
                    </button>
                    <button
                        type="button"
                        class="touch-target mr-1 inline-flex size-8 items-center justify-center rounded-full transition-[background-color,scale] duration-150 hover:bg-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-90"
                        :aria-label="`Close ${t.name}`"
                        @click="close(t.id)"
                    >
                        <X class="size-3.5" aria-hidden="true" />
                    </button>
                </div>
            </TransitionGroup>

            <!-- Fallback if the system will not keep its login inside CPSU ONE. -->
            <a
                v-if="active"
                :href="launch(active.id)"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-full px-3 text-sm font-medium text-primary transition-[background-color,scale] duration-150 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:h-12"
            >
                <ArrowSquareOut class="size-4" aria-hidden="true" />
                <span class="max-md:sr-only">Open in new tab</span>
                <span class="sr-only">(opens in a new tab)</span>
            </a>
        </header>

        <div
            class="relative flex min-h-[70dvh] flex-1 overflow-hidden rounded-2xl bg-muted/60"
        >
            <!-- Every open system stays loaded; switching tabs only hides the others. -->
            <div
                v-for="t in tabs"
                v-show="t.id === active?.id"
                :id="`panel-${t.id}`"
                :key="t.id"
                role="tabpanel"
                :aria-labelledby="`tab-${t.id}`"
                class="absolute inset-0 flex"
            >
                <!-- Skeleton of a generic page until the frame's load event; z-10 keeps it above the (white) frame. -->
                <!-- Fades out (150ms) when the system has loaded, instead of popping off; no enter animation. -->
                <Transition
                    leave-active-class="transition-opacity duration-150"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="loading[t.id] !== false"
                        role="status"
                        class="absolute inset-0 z-10 flex flex-col gap-6 overflow-hidden bg-background p-4 md:p-6"
                    >
                        <div class="flex items-center gap-4" aria-hidden="true">
                            <Skeleton class="size-10 shrink-0 rounded-full" />
                            <Skeleton class="h-4 w-40" />
                            <Skeleton class="ml-auto h-8 w-24 max-sm:hidden" />
                        </div>
                        <Skeleton
                            class="h-6 w-2/3 max-w-sm"
                            aria-hidden="true"
                        />
                        <div
                            class="grid gap-4 sm:grid-cols-3"
                            aria-hidden="true"
                        >
                            <Skeleton
                                v-for="n in 3"
                                :key="n"
                                class="h-24 rounded-2xl"
                            />
                        </div>
                        <div class="flex flex-col gap-2" aria-hidden="true">
                            <Skeleton
                                v-for="w in skeletonRows"
                                :key="w"
                                :class="['h-4', w]"
                            />
                        </div>
                        <p
                            class="mt-auto text-center text-sm text-muted-foreground"
                        >
                            Opening {{ t.name }}…
                        </p>
                    </div>
                </Transition>
                <!-- Same-origin launch route: authorizes, audits, then redirects into the system. -->
                <iframe
                    :src="launch(t.id)"
                    :title="t.name"
                    class="relative w-full flex-1 bg-background"
                    allow="clipboard-write; fullscreen"
                    @load="loading[t.id] = false"
                />
            </div>
        </div>
    </div>
</template>
