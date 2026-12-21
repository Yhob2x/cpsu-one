<script setup lang="ts">
import { appUrl } from '@/lib/url';
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <!-- Official CPSU seal; source file is public/brand/cpsu-logo.bmp. -->
    <img
        :src="appUrl('/brand/cpsu-logo.png')"
        alt="Central Philippines State University seal"
        :class="['rounded-full object-contain', className]"
        v-bind="$attrs"
    />
</template>
