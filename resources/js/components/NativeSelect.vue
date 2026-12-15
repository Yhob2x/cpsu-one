<script setup lang="ts">
// A native <select> styled like ui/input: native keeps the platform picker on phones.
const model = defineModel<unknown>();
</script>

<template>
    <select
        v-model="model"
        class="h-10 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive md:text-sm"
    >
        <slot />
    </select>
</template>
