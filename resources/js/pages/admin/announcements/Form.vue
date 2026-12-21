<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Options } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Announcements', href: appUrl('/admin/announcements') },
        ],
    },
});

const props = defineProps<{
    announcement?: {
        id: number;
        title: string;
        body: string;
        category: string;
        published_at: string | null;
        expires_at: string | null;
    };
    categories: Options;
}>();

// datetime-local wants "YYYY-MM-DDTHH:mm" in local time.
const nowLocal = () => {
    const d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 16);
};

const form = useForm({
    title: props.announcement?.title ?? '',
    body: props.announcement?.body ?? '',
    category: props.announcement?.category ?? 'general',
    published_at: props.announcement
        ? (props.announcement.published_at ?? '')
        : nowLocal(),
    expires_at: props.announcement?.expires_at ?? '',
});

const submit = () => {
    const payload = form.transform((data) => ({
        ...data,
        published_at: data.published_at || null,
        expires_at: data.expires_at || null,
    }));

    return props.announcement
        ? payload.put(appUrl(`/admin/announcements/${props.announcement.id}`))
        : payload.post(appUrl('/admin/announcements'));
};
</script>

<template>
    <Head :title="announcement ? 'Edit announcement' : 'New announcement'" />

    <form
        data-mark-required
        class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-6 md:px-6"
        @submit.prevent="submit"
    >
        <Heading
            :title="announcement ? 'Edit announcement' : 'New announcement'"
            description="Text is shown exactly as typed (no HTML). Every announcement goes to the whole university. Leave the publish date empty to save as a draft."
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
            </div>
            <div class="grid gap-2">
                <Label for="published_at">Publish at</Label>
                <Input
                    id="published_at"
                    v-model="form.published_at"
                    type="datetime-local"
                />
                <InputError
                    for="published_at"
                    :message="form.errors.published_at"
                />
            </div>
            <div class="grid gap-2">
                <Label for="expires_at">Expires at (optional)</Label>
                <Input
                    id="expires_at"
                    v-model="form.expires_at"
                    type="datetime-local"
                />
                <InputError
                    for="expires_at"
                    :message="form.errors.expires_at"
                />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="body">Message</Label>
            <textarea
                id="body"
                v-model="form.body"
                rows="8"
                required
                class="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
            <InputError for="body" :message="form.errors.body" />
        </div>

        <div class="flex items-center gap-4">
            <Button type="submit" :disabled="form.processing"
                >Save announcement</Button
            >
            <Button variant="ghost" as-child
                ><Link :href="appUrl('/admin/announcements')"
                    >Cancel</Link
                ></Button
            >
        </div>
    </form>
</template>
