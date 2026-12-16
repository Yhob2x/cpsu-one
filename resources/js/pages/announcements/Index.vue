<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { MegaphoneIcon as Megaphone } from 'dafyn/vue';
import AnnouncementCard from '@/components/AnnouncementCard.vue';
import EmptyState from '@/components/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import Pager from '@/components/Pager.vue';
import type { AnnouncementSummary, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Updates', href: '/announcements' }],
    },
});

defineProps<{ announcements: Paginated<AnnouncementSummary> }>();
</script>

<template>
    <Head title="Updates" />

    <div
        class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 px-4 py-6 md:px-6"
    >
        <Heading
            title="Updates"
            description="University-wide announcements plus those for your campus and office."
        />

        <div
            v-if="announcements.data.length"
            class="stagger grid grid-cols-1 gap-4"
        >
            <AnnouncementCard
                v-for="a in announcements.data"
                :key="a.id"
                :announcement="a"
            />
        </div>
        <EmptyState
            v-else
            :icon="Megaphone"
            title="No announcements"
            description="There are no current announcements for you."
        />

        <Pager :page="announcements" />
    </div>
</template>
