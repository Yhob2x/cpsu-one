<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CalendarEntry } from '@/lib/calendarCategories';
import type { Options } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Calendar', href: appUrl('/admin/calendar') }],
    },
});

const props = defineProps<{ event?: CalendarEntry; categories: Options }>();

const form = useForm({
    title: props.event?.title ?? '',
    category: props.event?.category ?? 'event',
    starts_on: props.event?.start ?? '',
    ends_on: props.event?.end ?? '',
});

const submit = () => {
    const payload = form.transform((data) => ({
        ...data,
        ends_on: data.ends_on || null,
    }));

    return props.event
        ? payload.put(appUrl(`/admin/calendar/${props.event.id}`))
        : payload.post(appUrl('/admin/calendar'));
};
</script>

<template>
    <Head :title="event ? 'Edit calendar entry' : 'New calendar entry'" />

    <form
        data-mark-required
        class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-6 md:px-6"
        @submit.prevent="submit"
    >
        <Heading
            :title="event ? 'Edit calendar entry' : 'New calendar entry'"
            description="Shown on every employee's dashboard. Leave the end date empty for a one-day entry."
        />

        <div class="grid gap-2">
            <Label for="title">Title</Label>
            <Input id="title" v-model="form.title" required />
            <InputError for="title" :message="form.errors.title" />
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="grid gap-2">
                <Label for="category">Category</Label>
                <NativeSelect id="category" v-model="form.category">
                    <option
                        v-for="(label, value) in categories"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </NativeSelect>
                <InputError for="category" :message="form.errors.category" />
            </div>
            <div class="grid gap-2">
                <Label for="starts_on">Date</Label>
                <Input
                    id="starts_on"
                    v-model="form.starts_on"
                    type="date"
                    required
                />
                <InputError for="starts_on" :message="form.errors.starts_on" />
            </div>
            <div class="grid gap-2">
                <Label for="ends_on">Until (optional)</Label>
                <Input
                    id="ends_on"
                    v-model="form.ends_on"
                    type="date"
                    :min="form.starts_on || undefined"
                />
                <InputError for="ends_on" :message="form.errors.ends_on" />
            </div>
        </div>

        <div class="flex items-center gap-4">
            <Button type="submit" :disabled="form.processing"
                >Save entry</Button
            >
            <Button variant="ghost" as-child
                ><Link :href="appUrl('/admin/calendar')">Cancel</Link></Button
            >
        </div>
    </form>
</template>
