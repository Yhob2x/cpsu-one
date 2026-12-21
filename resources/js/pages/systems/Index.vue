<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, router } from '@inertiajs/vue3';
import {
    AppWindowIcon as AppWindow,
    SearchIcon as MagnifyingGlass,
    StarIcon as Star,
} from 'dafyn/vue';
import { useDebounceFn } from '@vueuse/core';
import { ref, watch } from 'vue';
import ApplicationCard from '@/components/ApplicationCard.vue';
import EmptyState from '@/components/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import type { SystemCard } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Services', href: appUrl('/systems') }],
    },
});

const props = defineProps<{
    systems: SystemCard[];
    categories: { id: number; name: string }[];
    filters: { search?: string; category?: number; favorites?: boolean };
}>();

const search = ref(props.filters.search ?? '');
// One chip at a time: '' = all, 'favorites', or a category id.
const view = ref(
    props.filters.favorites
        ? 'favorites'
        : props.filters.category
          ? String(props.filters.category)
          : '',
);

const apply = useDebounceFn(() => {
    router.get(
        appUrl('/systems'),
        {
            search: search.value || undefined,
            favorites: view.value === 'favorites' ? 1 : undefined,
            category:
                view.value && view.value !== 'favorites'
                    ? view.value
                    : undefined,
        },
        { preserveState: true, replace: true },
    );
}, 300);

watch([search, view], apply);

const chip = (active: boolean) =>
    active
        ? 'bg-primary text-primary-foreground'
        : 'bg-muted/60 text-foreground hover:bg-muted';
</script>

<template>
    <Head title="Services" />

    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-6 md:px-6"
    >
        <Heading
            title="Services"
            description="Every system you have access to. Select one to open it."
        />

        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            role="search"
        >
            <label
                class="flex h-12 items-center gap-3 rounded-2xl bg-muted/60 px-4 focus-within:ring-2 focus-within:ring-ring lg:order-2 lg:w-80"
            >
                <MagnifyingGlass
                    class="size-5 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <span class="sr-only">Search services</span>
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search by name, code or category"
                    class="h-full min-w-0 flex-1 bg-transparent text-base outline-none placeholder:text-muted-foreground md:text-sm"
                />
            </label>

            <div
                class="-mx-4 flex [scrollbar-width:none] gap-2 overflow-x-auto px-4 md:mx-0 md:flex-wrap md:px-0 [&::-webkit-scrollbar]:hidden"
                role="group"
                aria-label="Filter services"
            >
                <button
                    type="button"
                    class="h-10 shrink-0 rounded-full px-4 text-sm font-medium transition focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:h-12"
                    :class="chip(view === '')"
                    :aria-pressed="view === ''"
                    @click="view = ''"
                >
                    All
                </button>
                <button
                    type="button"
                    class="inline-flex h-10 shrink-0 items-center gap-2 rounded-full px-4 text-sm font-medium transition focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:h-12"
                    :class="chip(view === 'favorites')"
                    :aria-pressed="view === 'favorites'"
                    @click="view = 'favorites'"
                >
                    <Star class="size-4" variant="solid" aria-hidden="true" />
                    Favorites
                </button>
                <button
                    v-for="c in categories"
                    :key="c.id"
                    type="button"
                    class="h-10 shrink-0 rounded-full px-4 text-sm font-medium transition focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:h-12"
                    :class="chip(view === String(c.id))"
                    :aria-pressed="view === String(c.id)"
                    @click="view = String(c.id)"
                >
                    {{ c.name }}
                </button>
            </div>
        </div>

        <div
            v-if="systems.length"
            class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-4"
        >
            <ApplicationCard v-for="s in systems" :key="s.id" :system="s" />
        </div>
        <EmptyState
            v-else
            :icon="AppWindow"
            :title="
                view === 'favorites' && !search
                    ? 'No favorites yet'
                    : 'No services found'
            "
            :description="
                view === 'favorites' && !search
                    ? 'Tap the star on a system to keep it here.'
                    : search || view
                      ? 'Try a different search or filter.'
                      : 'No systems have been assigned to you yet. Contact your CPSU ONE administrator if you need access.'
            "
        />
    </div>
</template>
