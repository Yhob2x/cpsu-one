<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Paginated } from '@/types';

defineProps<{ page: Paginated<unknown> }>();

// Laravel labels arrive as "&laquo; Previous" / "Next &raquo;": show plain text instead of raw HTML.
const label = (raw: string) =>
    raw.replace('&laquo;', '‹').replace('&raquo;', '›');
</script>

<template>
    <nav
        v-if="page.last_page > 1"
        class="flex flex-wrap items-center gap-1"
        aria-label="Pagination"
    >
        <template v-for="link in page.links" :key="link.label">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-md px-3 text-sm transition-[background-color,scale] duration-150 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] pointer-coarse:min-h-12 pointer-coarse:min-w-12"
                :class="{
                    'bg-primary text-primary-foreground hover:bg-primary':
                        link.active,
                }"
                :aria-current="link.active ? 'page' : undefined"
            >
                {{ label(link.label) }}
            </Link>
            <span v-else class="px-3 py-1.5 text-sm text-muted-foreground">
                {{ label(link.label) }}
            </span>
        </template>
        <span class="ml-auto text-sm text-muted-foreground">
            {{ page.total }} total
        </span>
    </nav>
</template>
