<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { LoaderIcon as Loader2Icon } from "dafyn/vue";
import { cn } from "@/lib/utils"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <Loader2Icon
    role="status"
    aria-label="Loading"
    :class="cn('size-4 animate-spin [animation-duration:750ms]', props.class)"
  />
</template>
