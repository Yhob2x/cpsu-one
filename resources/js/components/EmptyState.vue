<script setup lang="ts">
import type { Component as IconComponent } from 'vue';

defineProps<{ title: string; description?: string; icon?: IconComponent }>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-2 rounded-2xl bg-muted/40 p-8 text-center"
    >
        <component
            :is="icon"
            v-if="icon"
            class="size-8 text-muted-foreground"
            aria-hidden="true"
        />
        <p class="font-medium">{{ title }}</p>
        <p v-if="description" class="max-w-sm text-sm text-muted-foreground">
            {{ description }}
        </p>
        <slot />
    </div>
</template>
