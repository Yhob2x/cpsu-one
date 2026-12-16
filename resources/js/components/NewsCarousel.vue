<script setup lang="ts">
import { NewspaperIcon as Newspaper } from 'dafyn/vue';
import { ref } from 'vue';
import type { NewsItem } from '@/types';

/** Full-width banner of Featured CPSU News; each slide opens the story on cpsu.edu.ph. */
const props = defineProps<{ items: NewsItem[] }>();

const track = ref<HTMLElement>();
const active = ref(0);

function onScroll() {
    const el = track.value;

    if (el) {
        active.value = Math.round(
            el.scrollLeft / (el.scrollWidth / props.items.length),
        );
    }
}

function goTo(i: number) {
    const el = track.value;
    el?.scrollTo({
        left: (el.scrollWidth / props.items.length) * i,
        behavior: 'smooth',
    });
}
</script>

<template>
    <div aria-roledescription="carousel" aria-label="Featured CPSU News">
        <div
            ref="track"
            class="flex snap-x snap-mandatory [scrollbar-width:none] gap-4 overflow-x-auto [&::-webkit-scrollbar]:hidden"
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
                class="relative block aspect-[16/9] shrink-0 basis-full snap-start overflow-hidden rounded-3xl bg-brand-soft focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none md:aspect-[21/9] lg:aspect-[4/1]"
            >
                <img
                    v-if="item.image"
                    :src="item.image"
                    alt=""
                    :loading="i === 0 ? 'eager' : 'lazy'"
                    class="absolute inset-0 size-full object-cover"
                />
                <Newspaper
                    v-else
                    class="absolute top-1/3 left-1/2 size-12 -translate-x-1/2 text-primary/40"
                    aria-hidden="true"
                />
                <!-- Scrim keeps white text readable on any photo -->
                <span
                    class="absolute inset-x-0 bottom-0 flex flex-col gap-1 bg-gradient-to-t from-black/80 via-black/55 to-transparent p-4 pt-12 text-white"
                >
                    <span
                        v-if="item.date"
                        class="text-xs font-medium text-white/85"
                    >
                        {{ item.date }}
                    </span>
                    <span
                        class="line-clamp-2 leading-snug font-semibold text-balance"
                    >
                        {{ item.title }}
                    </span>
                </span>
            </a>
        </div>

        <div v-if="items.length > 1" class="mt-1 flex justify-center">
            <button
                v-for="(item, i) in items"
                :key="item.url"
                type="button"
                class="touch-target flex h-6 min-w-6 items-center justify-center rounded-full px-1 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :aria-label="`Show news ${i + 1}`"
                :aria-current="i === active ? 'true' : undefined"
                @click="goTo(i)"
            >
                <!-- 8px dot inside a 24px hit area (WCAG 2.5.8); inactive dots use the 3:1 input-border token (WCAG 1.4.11) -->
                <span
                    class="h-2 rounded-full transition-[width,background-color]"
                    :class="i === active ? 'w-5 bg-primary' : 'w-2 bg-input'"
                />
            </button>
        </div>
    </div>
</template>
