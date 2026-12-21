<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Deferred, Head, usePoll } from '@inertiajs/vue3';
import { MegaphoneIcon as Megaphone } from 'dafyn/vue';
import AnnouncementCard from '@/components/AnnouncementCard.vue';
import EmptyState from '@/components/EmptyState.vue';
import HrisAnnouncementCard from '@/components/HrisAnnouncementCard.vue';
import type { HrisAnnouncement } from '@/components/HrisAnnouncementCard.vue';
import Heading from '@/components/Heading.vue';
import Pager from '@/components/Pager.vue';
import PushToggle from '@/components/PushToggle.vue';
import { Skeleton } from '@/components/ui/skeleton';
import type { AnnouncementSummary, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Updates', href: appUrl('/announcements') }],
    },
});

defineProps<{
    announcements: Paginated<AnnouncementSummary>;
    hris?: HrisAnnouncement[];
}>();

// HRIS announcements change in HRIS: reload just them every minute (the server caches HRIS for a minute too).
usePoll(60_000, { only: ['hris'] });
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

        <PushToggle />

        <!-- From HRIS: current announcements only, so an item leaves this list when it ends or is hidden in HRIS. -->
        <Deferred data="hris">
            <template #fallback>
                <Skeleton class="h-24 rounded-2xl" />
            </template>
            <section
                v-if="hris?.length"
                class="flex flex-col gap-3"
                aria-labelledby="hris-heading"
            >
                <h2
                    id="hris-heading"
                    class="text-sm font-semibold text-muted-foreground"
                >
                    From HRIS
                </h2>
                <HrisAnnouncementCard
                    v-for="a in hris"
                    :key="a.id"
                    :announcement="a"
                />
            </section>
        </Deferred>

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
            v-else-if="!hris?.length"
            :icon="Megaphone"
            title="No announcements"
            description="There are no current announcements for you."
        />

        <Pager :page="announcements" />
    </div>
</template>
