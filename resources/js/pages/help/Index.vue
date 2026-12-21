<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head } from '@inertiajs/vue3';
import { LifebuoyIcon as Lifebuoy } from 'dafyn/vue';
import EmptyState from '@/components/EmptyState.vue';
import Heading from '@/components/Heading.vue';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Help', href: appUrl('/help') }] },
});

defineProps<{
    /** The user guide (docs/18) rendered on the server with raw HTML stripped. */
    html: string;
    supportContact: string | null;
}>();
</script>

<template>
    <Head title="Help" />

    <div
        class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 px-4 py-6 md:px-6"
    >
        <Heading
            title="Help"
            description="How to use CPSU ONE. The same guide is kept in the project documentation."
        />

        <p class="rounded-2xl bg-brand-soft p-4 text-sm">
            <span class="font-semibold">Still need help?</span>
            Contact {{ supportContact || 'your CPSU ONE administrator' }}.
        </p>

        <!-- Guide headings start at h2 (Part A/B) under the page h1. -->
        <article
            v-if="html"
            class="text-sm leading-relaxed md:text-base [&_a]:text-primary [&_a]:underline [&_h2]:mt-6 [&_h2]:text-lg [&_h2]:font-semibold [&_h3]:mt-6 [&_h3]:font-semibold [&_li]:mt-1 [&_ol]:mt-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mt-2 [&_strong]:font-semibold [&_table]:mt-4 [&_table]:w-full [&_table]:text-left [&_td]:border-t [&_td]:p-2 [&_td]:align-top [&_th]:bg-muted/60 [&_th]:p-2 [&_th]:font-medium [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-5 [&>h2:first-child]:mt-0"
            v-html="html"
        />
        <EmptyState
            v-else
            :icon="Lifebuoy"
            title="The guide is not available"
            description="The user guide could not be loaded on this server. Contact your CPSU ONE administrator."
        />
    </div>
</template>
