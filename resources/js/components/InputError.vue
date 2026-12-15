<script setup lang="ts">
import { onMounted, watch } from 'vue';

const props = defineProps<{
    message?: string;
    /** Id of the field this error belongs to: it gets aria-invalid and aria-describedby while the error shows. */
    for?: string;
}>();

const errorId = () => (props.for ? `${props.for}-error` : undefined);

// shortcut: sets attributes on the field by id instead of passing props through every input component; fine while ids are unique per page.
const link = () => {
    const field = props.for ? document.getElementById(props.for) : null;

    if (!field) {
        return;
    }

    if (props.message) {
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', errorId()!);
    } else {
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-describedby');
    }
};

onMounted(link);
watch(() => props.message, link, { flush: 'post' });
</script>

<template>
    <!-- role="alert": screen readers announce the error as it appears (WCAG 3.3.1). -->
    <p
        v-if="message"
        :id="errorId()"
        role="alert"
        class="text-sm text-red-600 dark:text-red-500"
    >
        {{ message }}
    </p>
</template>
