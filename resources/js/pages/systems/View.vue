<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    PhArrowLeft as ArrowLeft,
    PhArrowSquareOut as ArrowSquareOut,
    PhX as X,
} from '@phosphor-icons/vue';
import { useSessionStorage } from '@vueuse/core';
import { computed, reactive, ref } from 'vue';
import { Spinner } from '@/components/ui/spinner';
import { systemIcon } from '@/lib/systemIcons';
import type { SystemCard } from '@/types';

const props = defineProps<{ system: SystemCard }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Services', href: '/systems' }],
    },
});

type Tab = Pick<SystemCard, 'id' | 'name' | 'code' | 'icon'>;

// Open systems for this window; only display data, access is checked again on every launch.
const tabs = useSessionStorage<Tab[]>('cpsu-one:open-systems', []);
if (!tabs.value.some((t) => t.id === props.system.id)) {
    const { id, name, code, icon } = props.system;
    tabs.value = [...tabs.value, { id, name, code, icon }];
}

// shortcut: switching tabs does not change the URL, so a refresh reopens the system the page was loaded for.
const activeId = ref(props.system.id);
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

const loading = reactive<Record<number, boolean>>({});
const launch = (id: number) => `/systems/${id}/launch`;

const close = (id: number) => {
    const i = tabs.value.findIndex((t) => t.id === id);
    tabs.value = tabs.value.filter((t) => t.id !== id);

    if (!tabs.value.length) {
        router.visit('/systems');
    } else if (activeId.value === id) {
        activeId.value = tabs.value[Math.max(0, i - 1)].id;
    }
};
</script>

<template>
    <Head :title="active?.name ?? system.name" />
    <div class="flex flex-1 flex-col gap-2 p-2 md:p-4">
        <header class="flex items-center gap-1">
            <Link
                href="/systems"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-full hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:size-12"
                aria-label="Back to Services"
            >
                <ArrowLeft class="size-5" aria-hidden="true" />
            </Link>

            <div
                role="tablist"
                aria-label="Open systems"
                class="flex min-w-0 flex-1 gap-1 overflow-x-auto"
            >
                <div
                    v-for="t in tabs"
                    :key="t.id"
                    class="group flex h-10 shrink-0 items-center rounded-full transition-colors"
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
                        class="touch-target mr-1 inline-flex size-8 items-center justify-center rounded-full hover:bg-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :aria-label="`Close ${t.name}`"
                        @click="close(t.id)"
                    >
                        <X class="size-3.5" weight="bold" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <!-- Fallback if the system will not keep its login inside CPSU ONE. -->
            <a
                v-if="active"
                :href="launch(active.id)"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-full px-3 text-sm font-medium text-primary hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:h-12"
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
                <div
                    v-if="loading[t.id] !== false"
                    class="absolute inset-0 flex items-center justify-center gap-2 text-sm text-muted-foreground"
                >
                    <Spinner /> Opening {{ t.name }}…
                </div>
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
