<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import TeamsChat from '@/components/TeamsChat.vue';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Messages', href: appUrl('/chat') }] },
});

defineProps<{
    /** Chat to open first (?chat=), already checked by the server. */
    chat: string | null;
}>();

const unread = ref(0);
</script>

<template>
    <Head :title="unread ? `(${unread}) Messages` : 'Messages'" />

    <!-- Full-page Messages: fills the screen between the top bar and the bottom bar (phones), clear of the
         bottom bar's raised Scan button (10rem = 3.5 top bar + 4 bottom bar + 2 raised button + 0.5 gap). -->
    <div
        class="mx-auto flex h-[calc(100dvh-10rem-env(safe-area-inset-top)-env(safe-area-inset-bottom))] w-full max-w-7xl md:h-[calc(100dvh-3.5rem)] md:px-6 md:py-6"
    >
        <div class="flex min-h-0 w-full overflow-hidden md:rounded-2xl">
            <TeamsChat
                variant="page"
                :initial-chat="chat"
                @unread="unread = $event"
            />
        </div>
    </div>
</template>
