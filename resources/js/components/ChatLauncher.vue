<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ChatsIcon as Chats, CloseIcon as Close } from 'dafyn/vue';
import { computed, nextTick, ref, watch } from 'vue';
import TeamsChat from '@/components/TeamsChat.vue';

// Floating Messages: a button in the lower right of every page and the Teams chat panel it opens.
const page = usePage();
const teams = computed(() => page.props.teams);
// The full /chat page already shows everything.
const onChatPage = computed(() => page.url.startsWith('/chat'));

const open = ref(false);
const unread = ref(0);
const button = ref<HTMLButtonElement | null>(null);
const panelEl = ref<HTMLElement | null>(null);
// Mounted while connected (it keeps the unread count fresh) or once opened.
const mounted = computed(() => teams.value.connected || open.value);

const toggle = () => (open.value = !open.value);
const close = () => {
    open.value = false;
    nextTick(() => button.value?.focus());
};
watch(open, (on) => {
    if (on)
        nextTick(() =>
            panelEl.value?.querySelector<HTMLElement>('input, button')?.focus(),
        );
});
watch(onChatPage, (on) => on && (open.value = false));
</script>

<template>
    <template v-if="teams.enabled && !onChatPage">
        <!-- Panel: a floating window above the button (phones: full width with margins, above the bottom bar). -->
        <div
            v-if="mounted"
            v-show="open"
            ref="panelEl"
            role="dialog"
            aria-label="Messages"
            class="fixed inset-x-3 bottom-[calc(10rem+env(safe-area-inset-bottom))] z-50 flex h-[min(40rem,calc(100dvh-11rem-env(safe-area-inset-top)-env(safe-area-inset-bottom)))] overflow-hidden rounded-2xl border border-border bg-background shadow-2xl md:inset-x-auto md:right-6 md:bottom-24 md:h-[min(40rem,calc(100dvh-8rem))] md:w-[25rem]"
            @keydown.esc="close"
        >
            <TeamsChat
                variant="panel"
                :active="open"
                @close="close"
                @unread="unread = $event"
            />
        </div>

        <button
            ref="button"
            type="button"
            class="fixed right-4 bottom-[calc(5.75rem+env(safe-area-inset-bottom))] z-40 flex size-14 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg shadow-black/20 transition hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none active:scale-95 md:right-6 md:bottom-6"
            :aria-expanded="open"
            :aria-label="
                open
                    ? 'Close messages'
                    : unread
                      ? `Messages, ${unread} unread`
                      : 'Messages'
            "
            @click="toggle"
        >
            <Close v-if="open" class="size-6" aria-hidden="true" />
            <Chats v-else class="size-7" variant="solid" aria-hidden="true" />
            <span
                v-if="unread && !open"
                class="absolute -top-1 -right-1 flex h-6 min-w-6 items-center justify-center rounded-full bg-gold px-1.5 text-xs font-bold text-gold-foreground ring-2 ring-background"
                aria-hidden="true"
                >{{ unread > 99 ? '99+' : unread }}</span
            >
        </button>
    </template>
</template>
