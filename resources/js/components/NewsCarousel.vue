<script setup lang="ts">
import {
    ChevronLeftIcon as CaretLeft,
    ChevronRightIcon as CaretRight,
    NewspaperIcon as Newspaper,
} from 'dafyn/vue';
import { ref } from 'vue';
import type { NewsItem } from '@/types';

/**
 * Featured CPSU News as a row of cards, like eGovPH's "Featured" row: 1 card + a peek of the next on
 * phones, 2 on tablets, 3 on desktops. Each card opens the story on cpsu.edu.ph.
 */
defineProps<{ items: NewsItem[] }>();

const track = ref<HTMLElement>();
const atStart = ref(true);
const atEnd = ref(false);

function onScroll() {
    const el = track.value;

    if (el) {
        atStart.value = el.scrollLeft <= 1;
        atEnd.value = el.scrollLeft + el.clientWidth >= el.scrollWidth - 1;
    }
}

// One "page" of cards per press.
const page = (dir: 1 | -1) =>
    track.value?.scrollBy({
        left: dir * track.value.clientWidth,
        behavior: 'smooth',
    });
</script>

<template>
    <div
        class="relative"
        aria-roledescription="carousel"
        aria-label="Featured CPSU News"
    >
        <!-- Bleeds to the screen edge on phones so the next card peeks in. -->
        <div
            ref="track"
            class="-mx-4 flex snap-x snap-mandatory scroll-px-4 [scrollbar-width:none] gap-4 overflow-x-auto px-4 pb-1 md:mx-0 md:scroll-px-0 md:px-0 [&::-webkit-scrollbar]:hidden"
            @scroll.passive="onScroll"
        >
            <a
                v-for="(item, i) in items"
                :key="item.url"
                :href="item.url"
                target="_blank"
                rel="noopener noreferrer"
                aria-roledescription="slide"
                :aria-label="`${i + 1} of ${items.length}: ${item.title} (opens in a new tab)`"
                class="group flex shrink-0 basis-[82%] snap-start flex-col overflow-hidden rounded-2xl bg-muted/60 transition-[background-color,translate] duration-150 hover:-translate-y-0.5 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:basis-[calc((100%-1rem)/2)] lg:basis-[calc((100%-2rem)/3)]"
            >
                <span
                    class="relative block aspect-[16/10] overflow-hidden bg-brand-soft"
                >
                    <img
                        v-if="item.image"
                        :src="item.image"
                        alt=""
                        :loading="i < 3 ? 'eager' : 'lazy'"
                        class="absolute inset-0 size-full object-cover transition-[scale] duration-300 group-hover:scale-[1.03]"
                    />
                    <Newspaper
                        v-else
                        class="absolute top-1/2 left-1/2 size-10 -translate-1/2 text-primary/40"
                        variant="duo"
                        aria-hidden="true"
                    />
                </span>
                <span class="flex flex-1 flex-col gap-1.5 p-4">
                    <span
                        class="line-clamp-2 leading-snug font-semibold text-pretty"
                    >
                        {{ item.title }}
                    </span>
                    <span
                        v-if="item.date"
                        class="mt-auto text-xs text-muted-foreground"
                    >
                        {{ item.date }}
                    </span>
                </span>
            </a>
        </div>

        <!-- Desktop arrows; phones and tablets swipe. -->
        <template v-if="items.length > 3">
            <button
                v-for="dir in [-1, 1] as const"
                :key="dir"
                type="button"
                class="absolute top-[calc(50%-1.5rem)] hidden size-11 items-center justify-center rounded-full bg-background text-foreground shadow-md ring-1 ring-border transition-[opacity,scale] duration-150 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] disabled:pointer-events-none disabled:opacity-0 lg:flex"
                :class="dir < 0 ? '-left-5' : '-right-5'"
                :disabled="dir < 0 ? atStart : atEnd"
                :aria-label="dir < 0 ? 'Previous news' : 'Next news'"
                @click="page(dir)"
            >
                <component
                    :is="dir < 0 ? CaretLeft : CaretRight"
                    class="size-5"
                    aria-hidden="true"
                />
            </button>
        </template>
    </div>
</template>
