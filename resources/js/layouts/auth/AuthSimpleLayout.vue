<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { LockIcon } from 'dafyn/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Toaster } from '@/components/ui/sonner';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center bg-muted/40 p-4 md:p-10"
    >
        <main
            class="w-full max-w-md rounded-3xl bg-card p-6 shadow-sm ring-1 ring-border/60 sm:p-10"
        >
            <div class="flex flex-col items-center gap-6 text-center">
                <Link
                    :href="home()"
                    aria-label="CPSU ONE home"
                    class="flex items-center gap-3 rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-4 focus-visible:outline-none"
                >
                    <AppLogoIcon class="size-14 sm:size-16" alt="" />
                    <span class="h-10 w-px bg-border" aria-hidden="true" />
                    <span
                        class="text-3xl font-extrabold tracking-tight"
                        aria-hidden="true"
                    >
                        CPSU
                        <span class="relative text-primary">
                            ONE
                            <span
                                class="absolute -top-0.5 -right-1.5 h-1 w-4 -skew-x-12 rounded-sm bg-gold"
                            />
                        </span>
                    </span>
                </Link>

                <div class="space-y-1.5">
                    <!-- Pages without a title (the login page) use the tagline as their heading. -->
                    <component
                        :is="title ? 'p' : 'h1'"
                        class="text-2xl font-bold tracking-tight text-balance"
                    >
                        All university services.
                        <span class="text-primary">One app.</span>
                    </component>
                    <h1 v-if="title" class="pt-1 text-base font-semibold">
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="text-sm text-pretty text-muted-foreground"
                    >
                        {{ description }}
                    </p>
                </div>
            </div>

            <div class="mt-8 flex flex-col gap-6">
                <slot />
            </div>

            <footer
                class="mt-8 space-y-1 border-t pt-6 text-center text-xs text-muted-foreground"
            >
                <p class="flex items-center justify-center gap-1.5">
                    <LockIcon class="size-3.5" aria-hidden="true" />
                    Secure &amp; managed by CPSU
                </p>
                <p>Central Philippines State University · Negros Occidental</p>
            </footer>
        </main>

        <Toaster position="top-center" rich-colors />
    </div>
</template>
