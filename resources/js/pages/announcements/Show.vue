<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeftIcon as ArrowLeft } from 'dafyn/vue';
import StatusBadge from '@/components/StatusBadge.vue';
import type { AnnouncementSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Updates', href: appUrl('/announcements') }],
    },
});

defineProps<{
    announcement: AnnouncementSummary & {
        body: string;
        author: string | null;
        expires_at: string | null;
    };
}>();

const formatDate = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleString(undefined, {
              dateStyle: 'long',
              timeStyle: 'short',
          })
        : '';
</script>

<template>
    <Head :title="announcement.title" />

    <article
        class="mx-auto flex w-full max-w-3xl flex-col gap-4 px-4 py-6 md:px-6"
    >
        <Link
            :href="appUrl('/announcements')"
            class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="size-4" aria-hidden="true" /> All updates
        </Link>

        <header class="space-y-2">
            <StatusBadge :status="announcement.category" />
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ announcement.title }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ formatDate(announcement.published_at) }}
                <template v-if="announcement.author"
                    >· {{ announcement.author }}</template
                >
            </p>
        </header>

        <!-- Plain text with line breaks preserved; never rendered as HTML. -->
        <div class="leading-relaxed whitespace-pre-line">
            {{ announcement.body }}
        </div>

        <p v-if="announcement.expires_at" class="text-xs text-muted-foreground">
            Visible until {{ formatDate(announcement.expires_at) }}.
        </p>
    </article>
</template>
