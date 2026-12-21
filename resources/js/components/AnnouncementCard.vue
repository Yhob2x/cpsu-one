<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Link } from '@inertiajs/vue3';
import StatusBadge from '@/components/StatusBadge.vue';
import type { AnnouncementSummary } from '@/types';

defineProps<{ announcement: AnnouncementSummary }>();

const formatDate = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleDateString(undefined, {
              year: 'numeric',
              month: 'short',
              day: 'numeric',
          })
        : '';
</script>

<template>
    <Link
        :href="appUrl(`/announcements/${announcement.id}`)"
        class="block min-w-0 rounded-2xl bg-muted/60 p-4 transition-[background-color,scale] duration-150 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.98]"
    >
        <div class="flex items-center gap-2">
            <span
                v-if="!announcement.is_read"
                class="size-2 shrink-0 rounded-full bg-primary"
                role="img"
                aria-label="Unread"
            />
            <h3 class="flex-1 truncate font-medium">
                {{ announcement.title }}
            </h3>
            <StatusBadge
                v-if="announcement.category !== 'general'"
                :status="announcement.category"
            />
        </div>
        <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">
            {{ announcement.excerpt }}
        </p>
        <p class="mt-2 text-xs text-muted-foreground">
            {{ formatDate(announcement.published_at) }}
        </p>
    </Link>
</template>
