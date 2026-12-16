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

// Mouse drag-to-swipe; touch and trackpads already swipe through native scrolling.
const dragging = ref(false);
let drag: { x: number; left: number; moved: boolean } | null = null;

function onPointerDown(e: PointerEvent) {
    if (e.pointerType === 'mouse' && e.button === 0 && track.value) {
        drag = { x: e.clientX, left: track.value.scrollLeft, moved: false };
    }
}

function onPointerMove(e: PointerEvent) {
    const el = track.value;

    if (!drag || !el) {
        return;
    }

    const dx = e.clientX - drag.x;

    if (!drag.moved && Math.abs(dx) > 5) {
        drag.moved = true;
        dragging.value = true; // turns snapping off so the row follows the mouse
        el.setPointerCapture(e.pointerId);
    }

    if (drag.moved) {
        el.scrollLeft = drag.left - dx;
    }
}

function onPointerUp(e: PointerEvent) {
    const el = track.value;

    if (!drag?.moved || !el) {
        drag = null;

        return;
    }

    // Settle on the next card in the swipe direction, then turn snapping back on.
    // Swiping on past either end wraps to the other end.
    const step = (el.firstElementChild as HTMLElement).offsetWidth + 16; // card + gap-4
    const forward = e.clientX < drag.x;
    const max = el.scrollWidth - el.clientWidth;
    const left =
        forward && drag.left >= max - 1
            ? 0
            : !forward && drag.left <= 1
              ? max
              : (forward ? Math.ceil : Math.floor)(el.scrollLeft / step) * step;
    el.scrollTo({ left, behavior: 'smooth' });
    // shortcut: fixed delay instead of scrollend (Safari lacks it), fine for one short smooth scroll
    setTimeout(() => (dragging.value = false), 400);
    drag = null;
}

// Touch scrolls natively; this only adds the wrap when swiping on past either end.
let touch: { x: number; atStart: boolean; atEnd: boolean } | null = null;

function onTouchStart(e: TouchEvent) {
    touch = {
        x: e.touches[0].clientX,
        atStart: atStart.value,
        atEnd: atEnd.value,
    };
}

function onTouchEnd(e: TouchEvent) {
    const dx = e.changedTouches[0].clientX - (touch?.x ?? 0);

    if (touch && Math.abs(dx) > 40) {
        if (dx < 0 && touch.atEnd) {
            page(1);
        } else if (dx > 0 && touch.atStart) {
            page(-1);
        }
    }

    touch = null;
}

// A drag must not also open the story under the mouse.
function onClickCapture(e: MouseEvent) {
    if (dragging.value) {
        e.preventDefault();
        e.stopPropagation();
    }
}

// One "page" of cards per press; from either end it wraps to the other.
function page(dir: 1 | -1) {
    const el = track.value;

    if (!el) {
        return;
    }

    if (dir > 0 ? atEnd.value : atStart.value) {
        el.scrollTo({ left: dir > 0 ? 0 : el.scrollWidth, behavior: 'smooth' });
    } else {
        el.scrollBy({ left: dir * el.clientWidth, behavior: 'smooth' });
    }
}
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
            class="-mx-4 flex scroll-px-4 [scrollbar-width:none] gap-4 overflow-x-auto px-4 pb-1 md:mx-0 md:scroll-px-0 md:px-0 [&::-webkit-scrollbar]:hidden"
            :class="
                dragging
                    ? 'cursor-grabbing select-none'
                    : 'snap-x snap-mandatory'
            "
            @scroll.passive="onScroll"
            @pointerdown="onPointerDown"
            @pointermove="onPointerMove"
            @pointerup="onPointerUp"
            @pointercancel="onPointerUp"
            @touchstart.passive="onTouchStart"
            @touchend.passive="onTouchEnd"
            @click.capture="onClickCapture"
        >
            <a
                v-for="(item, i) in items"
                :key="item.url"
                :href="item.url"
                target="_blank"
                rel="noopener noreferrer"
                draggable="false"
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
                        draggable="false"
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
                class="absolute top-[calc(50%-1.5rem)] hidden size-11 items-center justify-center rounded-full bg-background text-foreground shadow-md ring-1 ring-border transition-[scale] duration-150 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] lg:flex"
                :class="dir < 0 ? '-left-5' : '-right-5'"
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
