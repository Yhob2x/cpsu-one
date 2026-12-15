<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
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
        class="flex min-h-svh flex-col items-center justify-center gap-8 bg-gradient-to-b from-brand-soft to-background p-6 md:p-10"
    >
        <div class="flex flex-col items-center gap-4 text-center">
            <Link :href="home()" class="rounded-full">
                <AppLogoIcon class="size-20 drop-shadow-md" />
            </Link>
            <span
                class="inline-flex items-center gap-1.5 rounded-full border border-primary/20 bg-background px-3 py-1 text-xs font-medium text-primary"
            >
                <span
                    class="size-1.5 rounded-full bg-gold"
                    aria-hidden="true"
                />
                Official CPSU Employee Platform
            </span>
            <p class="text-3xl font-bold tracking-tight md:text-4xl">
                All university services.
                <span class="text-primary">One app.</span>
            </p>
        </div>

        <div
            class="w-full max-w-sm rounded-2xl border bg-card p-6 shadow-xl shadow-primary/5 md:p-8"
        >
            <div class="flex flex-col gap-6">
                <div class="space-y-1 text-center">
                    <h1 class="text-xl font-semibold">{{ title }}</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </div>

        <p class="text-xs text-muted-foreground">
            Central Philippines State University · Negros Occidental
        </p>
        <Toaster position="top-center" rich-colors />
    </div>
</template>
