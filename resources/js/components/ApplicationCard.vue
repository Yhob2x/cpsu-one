<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    PhArrowUpRight as ArrowUpRight,
    PhStar as Star,
} from '@phosphor-icons/vue';
import { ref } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { categoryTint } from '@/lib/categoryTint';
import { systemIcon } from '@/lib/systemIcons';
import { systemLink } from '@/lib/systemLink';
import type { SystemCard } from '@/types';

const props = defineProps<{ system: SystemCard }>();
const link = systemLink(props.system);

// Pending flag: a double tap would otherwise post twice and undo itself.
const saving = ref(false);
const toggleFavorite = () =>
    router.post(
        `/systems/${props.system.id}/favorite`,
        {},
        {
            preserveScroll: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
        },
    );
</script>

<template>
    <article
        class="flex flex-col gap-4 rounded-2xl bg-muted/60 p-6 text-card-foreground transition-colors hover:bg-muted"
    >
        <div class="flex items-start justify-between gap-4">
            <div
                class="flex size-11 shrink-0 items-center justify-center rounded-xl"
                :class="categoryTint(system.category)"
            >
                <component
                    :is="systemIcon(system.icon)"
                    class="size-6"
                    weight="duotone"
                    aria-hidden="true"
                />
            </div>
            <button
                type="button"
                class="-m-1 flex size-10 items-center justify-center rounded-full text-muted-foreground transition hover:bg-background hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.96] disabled:opacity-60 pointer-coarse:size-12"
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
                    :weight="system.is_favorite ? 'fill' : 'regular'"
                    :class="{ 'text-gold-strong': system.is_favorite }"
                    aria-hidden="true"
                />
            </button>
        </div>

        <div class="min-w-0">
            <h3 class="truncate font-semibold">{{ system.name }}</h3>
            <p class="text-xs text-muted-foreground">
                {{ system.category ?? 'Uncategorized' }} · {{ system.code }}
            </p>
            <p
                v-if="system.description"
                class="mt-2 line-clamp-2 text-sm text-muted-foreground"
            >
                {{ system.description }}
            </p>
        </div>

        <div class="mt-auto flex items-center justify-between gap-2">
            <!-- Active is the normal state; only the exceptions get a badge. -->
            <StatusBadge
                v-if="system.status !== 'active'"
                :status="system.status"
            />
            <span v-else />
            <!-- In-app viewer or a new tab; either way through the audited launch route. -->
            <component
                :is="link.inApp ? Link : 'a'"
                v-if="link.href"
                :href="link.href"
                :target="link.inApp ? undefined : '_blank'"
                :rel="link.inApp ? undefined : 'noopener noreferrer'"
                class="inline-flex h-10 items-center gap-1.5 rounded-full bg-primary px-4 text-sm font-medium text-primary-foreground transition hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none active:scale-[0.96] pointer-coarse:h-12"
            >
                Open
                <ArrowUpRight class="size-4" weight="bold" aria-hidden="true" />
                <span v-if="!link.inApp" class="sr-only"
                    >(opens in a new tab)</span
                >
            </component>
            <span v-else class="text-sm text-muted-foreground">
                Unavailable
            </span>
        </div>
    </article>
</template>
