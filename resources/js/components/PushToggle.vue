<script setup lang="ts">
import { BellIcon as Bell, BellOffIcon as BellOff } from 'dafyn/vue';
import { onMounted } from 'vue';
import { Button } from '@/components/ui/button';
import { usePush } from '@/composables/usePush';

// The Updates page switch for HRIS notifications on this device. Hidden when push is unavailable here.
const { state, busy, check, turnOn, turnOff } = usePush();
onMounted(check);
</script>

<template>
    <section
        v-if="state !== 'hidden' && state !== 'checking'"
        class="flex items-start gap-4 rounded-2xl bg-muted/60 p-4 sm:items-center"
        aria-labelledby="push-heading"
    >
        <span
            class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-soft text-primary"
            aria-hidden="true"
        >
            <Bell v-if="state === 'on'" class="size-5" variant="solid" />
            <BellOff v-else-if="state === 'blocked'" class="size-5" />
            <Bell v-else class="size-5" />
        </span>
        <!-- Phones: the button sits under the text, aligned with it; wider: beside it. -->
        <div
            class="flex min-w-0 flex-1 flex-col items-start gap-3 sm:flex-row sm:items-center"
        >
            <div class="min-w-0 flex-1">
                <h2 id="push-heading" class="text-sm font-semibold">
                    {{
                        state === 'on'
                            ? 'Notifications are on'
                            : 'Get notified about HRIS updates'
                    }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    <template v-if="state === 'insecure'">
                        Notifications work only on the secure (https://) address
                        of CPSU ONE.
                    </template>
                    <template v-else-if="state === 'unsupported'">
                        This browser cannot show notifications. Open CPSU ONE in
                        Chrome, Edge, Firefox or Safari.
                    </template>
                    <template v-else-if="state === 'install'">
                        On iPhone or iPad, first add CPSU ONE to your Home
                        Screen (Share, then Add to Home Screen) and open it from
                        there.
                    </template>
                    <template v-else-if="state === 'blocked'">
                        Notifications are blocked for this site. Allow them in
                        your browser's site settings, then reload this page.
                    </template>
                    <template v-else-if="state === 'on'">
                        This device is notified when HRIS posts a new
                        announcement.
                    </template>
                    <template v-else>
                        A notification on this device when HRIS posts a new
                        announcement.
                    </template>
                </p>
            </div>
            <Button
                v-if="state === 'off'"
                class="min-h-10"
                :disabled="busy"
                @click="turnOn"
            >
                Turn on
            </Button>
            <Button
                v-else-if="state === 'on'"
                variant="outline"
                class="min-h-10"
                :disabled="busy"
                @click="turnOff"
            >
                Turn off
            </Button>
        </div>
    </section>
</template>
