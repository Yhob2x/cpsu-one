<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <AppLogoIcon class="size-8 shrink-0" alt="" />
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="truncate leading-tight font-bold text-primary">{{
            name
        }}</span>
        <span class="truncate text-2xs leading-tight text-muted-foreground">
            Central Philippines State University
        </span>
    </div>
</template>
