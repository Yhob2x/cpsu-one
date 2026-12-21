<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Link, router } from '@inertiajs/vue3';
import { useElementSize } from '@vueuse/core';
import { ArrowUpRightIcon as ArrowUpRight, StarIcon as Star } from 'dafyn/vue';
import { computed, ref, useTemplateRef } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { categoryTint } from '@/lib/categoryTint';
import { systemIcon } from '@/lib/systemIcons';
import { systemLink } from '@/lib/systemLink';
import type { SystemCard } from '@/types';

const props = defineProps<{ system: SystemCard }>();
const link = systemLink(props.system);

// Live preview only for active "CPSU ONE sign-in" systems: they allow CPSU ONE to frame them.
const hasPreview = link.inApp && props.system.status === 'active';
const PAGE_WIDTH = 1280; // the preview renders the page at desktop width, then scales it down
const frameBox = useTemplateRef<HTMLElement>('frameBox');
const { width } = useElementSize(frameBox);
const scale = computed(() => (width.value || PAGE_WIDTH) / PAGE_WIDTH);
const loaded = ref(false);

// Pending flag: a double tap would otherwise post twice and undo itself.
const saving = ref(false);
const toggleFavorite = () =>
    router.post(
        appUrl(`/systems/${props.system.id}/favorite`),
        {},
        {
            preserveScroll: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
        },
    );
</script>

<template>
    <!-- The whole card opens the system: the name's link is stretched over it (one link, one name for screen readers). -->
    <article
        class="group relative flex min-w-0 flex-col gap-2 rounded-2xl bg-muted/60 p-1.5 transition-[background-color,scale] duration-150 focus-within:ring-2 focus-within:ring-ring sm:gap-3 sm:p-2"
        :class="
            link.href
                ? 'hover:bg-muted has-[a:active]:scale-[0.98]'
                : 'opacity-80'
        "
    >
        <div
            ref="frameBox"
            class="relative aspect-[16/10] overflow-hidden rounded-xl ring-1 ring-border/70"
            :class="
                hasPreview ? 'bg-background' : categoryTint(system.category)
            "
        >
            <div
                v-if="!hasPreview || !loaded"
                class="absolute inset-0 flex items-center justify-center"
                aria-hidden="true"
            >
                <component
                    :is="systemIcon(system.icon)"
                    class="size-7 opacity-80 sm:size-10"
                    variant="duo"
                />
            </div>

            <!-- Read-only thumbnail of the system's plain page (no sign-in link, not a launch). -->
            <iframe
                v-if="hasPreview"
                :src="appUrl(`/systems/${system.id}/preview`)"
                :title="`Preview of ${system.name}`"
                loading="lazy"
                tabindex="-1"
                aria-hidden="true"
                inert
                sandbox="allow-scripts allow-same-origin"
                class="pointer-events-none absolute top-0 left-0 origin-top-left border-0 transition-[opacity,scale] duration-200"
                :class="loaded ? 'opacity-100' : 'opacity-0'"
                :style="{
                    width: `${PAGE_WIDTH}px`,
                    height: `${PAGE_WIDTH / 1.6}px`,
                    transform: `scale(${scale})`,
                }"
                @load="loaded = true"
            />

            <StatusBadge
                v-if="system.status !== 'active'"
                :status="system.status"
                class="pointer-events-none absolute top-1.5 left-1.5 sm:top-2 sm:left-2"
            />
        </div>

        <div class="flex items-center gap-1 pl-1.5 sm:gap-3 sm:px-2 sm:pb-1.5">
            <!-- Phones show two cards per row: no room for the icon, and the preview already shows it. -->
            <div
                class="hidden size-9 shrink-0 items-center justify-center rounded-lg sm:flex"
                :class="categoryTint(system.category)"
            >
                <component
                    :is="systemIcon(system.icon)"
                    class="size-5"
                    variant="duo"
                    aria-hidden="true"
                />
            </div>

            <div class="min-w-0 flex-1">
                <h3
                    class="flex items-center gap-1 text-sm leading-snug font-semibold sm:text-base"
                >
                    <component
                        :is="link.inApp ? Link : 'a'"
                        v-if="link.href"
                        :href="link.href"
                        :target="link.inApp ? undefined : '_blank'"
                        :rel="link.inApp ? undefined : 'noopener noreferrer'"
                        class="truncate after:absolute after:inset-0 after:rounded-2xl focus-visible:outline-none"
                    >
                        {{ system.name }}
                        <span v-if="!link.inApp" class="sr-only"
                            >(opens in a new tab)</span
                        >
                    </component>
                    <span v-else class="truncate">{{ system.name }}</span>
                    <ArrowUpRight
                        v-if="link.href"
                        class="size-4 shrink-0 text-muted-foreground opacity-0 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:opacity-100"
                        aria-hidden="true"
                    />
                </h3>
                <p class="truncate text-xs text-muted-foreground">
                    {{ system.code }} · {{ system.category ?? 'Uncategorized' }}
                    <template v-if="!link.href"> · Unavailable</template>
                </p>
            </div>

            <!-- Above the stretched link, so it toggles the favorite instead of opening the system. -->
            <button
                type="button"
                class="relative z-10 -mr-1 flex size-10 shrink-0 items-center justify-center rounded-full text-muted-foreground transition hover:bg-background hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] disabled:opacity-60 sm:pointer-coarse:size-12"
                :disabled="saving"
                :aria-pressed="system.is_favorite"
                :aria-label="
                    system.is_favorite
                        ? `Remove ${system.name} from favorites`
                        : `Add ${system.name} to favorites`
                "
                @click="toggleFavorite"
            >
                <Star
                    class="size-5"
                    :variant="system.is_favorite ? 'solid' : 'line'"
                    :class="{ 'text-gold-strong': system.is_favorite }"
                    aria-hidden="true"
                />
            </button>
        </div>
    </article>
</template>
