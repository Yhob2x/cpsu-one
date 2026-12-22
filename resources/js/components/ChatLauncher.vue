<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { usePage } from '@inertiajs/vue3';
import { ChatsIcon as Chats, CloseIcon as Close } from 'dafyn/vue';
import { computed, nextTick, ref, watch } from 'vue';
import TeamsChat from '@/components/TeamsChat.vue';

// Floating Messages: a button in the lower right of every page and the Teams chat panel it opens.
const page = usePage();
const teams = computed(() => page.props.teams);
// The full /chat page already shows everything; Scan is a full-screen camera/QR view with its own controls.
const onChatPage = computed(
    () =>
        page.url.startsWith(appUrl('/chat')) ||
        page.url.startsWith(appUrl('/scan')),
);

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
            // focusVisible false: no focus ring flashing on a tap (keyboard users still see it once they move).
            panelEl.value
                ?.querySelector<HTMLElement>('input, button')
                ?.focus({ focusVisible: false } as FocusOptions),
        );
});
watch(onChatPage, (on) => on && (open.value = false));
</script>

<template>
    <template v-if="teams.enabled && !onChatPage">
        <!-- Phones: dim the page (bottom bar included); a tap outside closes. -->
        <Transition
            enter-active-class="transition-opacity duration-200 motion-reduce:transition-none"
            leave-active-class="transition-opacity duration-150 motion-reduce:transition-none"
            enter-from-class="opacity-0"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-[45] bg-black/40 md:hidden"
                aria-hidden="true"
                @click="close"
            />
        </Transition>

        <!-- Panel: a floating card. Phones: low on the screen over the bottom bar, the page top still visible.
             md and up: a window above the button. -->
        <Transition
            enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
            leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
            enter-from-class="translate-y-6 opacity-0 md:translate-y-2"
            leave-to-class="translate-y-6 opacity-0 md:translate-y-2"
        >
            <div
                v-if="mounted"
                v-show="open"
                ref="panelEl"
                role="dialog"
                aria-modal="true"
                aria-label="Messages"
                class="fixed inset-x-2 bottom-[calc(0.5rem+env(safe-area-inset-bottom))] z-50 flex h-[min(40rem,calc(100dvh-4.5rem-env(safe-area-inset-top)-env(safe-area-inset-bottom)))] overflow-hidden rounded-3xl bg-background shadow-2xl ring-1 ring-border md:inset-x-auto md:right-6 md:bottom-24 md:h-[min(40rem,calc(100dvh-8rem))] md:w-[25rem] md:rounded-2xl"
                @keydown.esc="close"
            >
                <TeamsChat
                    variant="panel"
                    :active="open"
                    @close="close"
                    @unread="unread = $event"
                />
            </div>
        </Transition>

        <button
            ref="button"
            type="button"
            class="fixed right-4 bottom-[calc(5.75rem+env(safe-area-inset-bottom))] z-40 flex size-14 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg shadow-black/20 transition hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none active:scale-95 md:right-6 md:bottom-6"
            :class="{ 'max-md:hidden': open }"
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
