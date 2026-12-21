<script setup lang="ts">
import { BellIcon as Bell } from 'dafyn/vue';
import { onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { usePush } from '@/composables/usePush';

/**
 * Asks once per device, the first time CPSU ONE is opened, whether to turn on HRIS notifications.
 * Any answer (or closing it) is remembered on the device; the Updates page keeps the switch.
 */
const ASKED = 'cpsu-push-asked';

const { state, busy, check, turnOn } = usePush();
const open = ref(false);

onMounted(async () => {
    if (localStorage.getItem(ASKED)) return;
    await check();
    // Ask when it can be turned on here; otherwise say once what is needed (never stay silent).
    if (!['off', 'install', 'insecure', 'unsupported'].includes(state.value))
        return;
    // Let the page settle first, so the question is not the first thing that flashes in.
    setTimeout(() => (open.value = true), 1500);
});

watch(open, (isOpen) => {
    if (isOpen) localStorage.setItem(ASKED, '1');
});

const accept = async () => {
    await turnOn();
    open.value = false;
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader
                class="items-center text-center sm:items-start sm:text-left"
            >
                <span
                    class="mb-2 flex size-12 items-center justify-center rounded-full bg-brand-soft text-primary"
                    aria-hidden="true"
                >
                    <Bell class="size-6" />
                </span>
                <DialogTitle>Turn on notifications?</DialogTitle>
                <DialogDescription>
                    <template v-if="state === 'insecure'">
                        Notifications work only on the secure (https://) address
                        of CPSU ONE. Open CPSU ONE from its https link, then
                        turn them on.
                    </template>
                    <template v-else-if="state === 'unsupported'">
                        This browser cannot show notifications. Open CPSU ONE in
                        Chrome, Edge, Firefox or Safari (not inside Messenger or
                        Facebook), then turn them on in Updates.
                    </template>
                    <template v-else-if="state === 'install'">
                        To get a notification when HRIS posts a new
                        announcement, add CPSU ONE to your Home Screen (Share,
                        then Add to Home Screen), open it from there and turn
                        notifications on in Updates.
                    </template>
                    <template v-else>
                        Get a notification on this device when HRIS posts a new
                        announcement. You can turn it off anytime in Updates.
                    </template>
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <template v-if="state !== 'off'">
                    <Button class="min-h-10" @click="open = false">OK</Button>
                </template>
                <template v-else>
                    <Button
                        variant="outline"
                        class="min-h-10"
                        :disabled="busy"
                        @click="open = false"
                    >
                        Not now
                    </Button>
                    <Button class="min-h-10" :disabled="busy" @click="accept">
                        Turn on
                    </Button>
                </template>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
