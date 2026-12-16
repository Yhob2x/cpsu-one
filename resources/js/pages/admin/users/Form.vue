<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { Options } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Roles', href: '/admin/users' }] },
});

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        hris_employee_id: number | null;
        campus: string | null;
        office: string | null;
        status: string;
        role_ids: number[];
    };
    roles: { id: number; name: string; description: string | null }[];
    statuses: Options;
}>();

const form = useForm({
    status: props.user.status,
    role_ids: props.user.role_ids,
});

const details: [string, string | null][] = [
    ['Email', props.user.email],
    [
        'HRIS ID',
        props.user.hris_employee_id
            ? `#${props.user.hris_employee_id}`
            : 'Not linked',
    ],
    ['Campus', props.user.campus],
    ['Office', props.user.office],
];
</script>

<template>
    <Head :title="`Edit ${user.name}`" />

    <form
        class="mx-auto flex w-full max-w-3xl flex-col gap-8 px-4 py-6 md:px-6"
        @submit.prevent="form.put(`/admin/users/${user.id}`)"
    >
        <Heading
            :title="user.name"
            description="Name, email, campus and office come from HRIS. Here you change CPSU ONE access only; changes are recorded in the audit log."
        />

        <dl class="grid gap-4 rounded-2xl bg-muted/60 p-4 sm:grid-cols-2">
            <div v-for="[label, value] in details" :key="label">
                <dt class="text-xs text-muted-foreground">{{ label }}</dt>
                <dd class="text-sm font-medium break-all">
                    {{ value || '—' }}
                </dd>
            </div>
        </dl>

        <div class="grid max-w-xs gap-2">
            <Label for="status">CPSU ONE account status</Label>
            <NativeSelect id="status" v-model="form.status">
                <option
                    v-for="(label, value) in statuses"
                    :key="value"
                    :value="value"
                >
                    {{ label }}
                </option>
            </NativeSelect>
            <InputError for="status" :message="form.errors.status" />
        </div>

        <fieldset class="grid gap-4">
            <legend class="mb-2 font-medium">Portal roles</legend>
            <p class="text-sm text-muted-foreground">
                Portal roles control CPSU ONE only. They do not grant access
                inside other university systems.
            </p>
            <label
                v-for="r in roles"
                :key="r.id"
                class="flex items-start gap-4 rounded-lg border p-4"
            >
                <input
                    v-model="form.role_ids"
                    type="checkbox"
                    :value="r.id"
                    class="mt-1 size-4 accent-primary"
                />
                <span>
                    <span class="block text-sm font-medium">{{ r.name }}</span>
                    <span class="block text-xs text-muted-foreground">{{
                        r.description
                    }}</span>
                </span>
            </label>
            <InputError :message="form.errors.role_ids" />
        </fieldset>

        <div class="flex items-center gap-4">
            <Button type="submit" :disabled="form.processing">
                Save changes
            </Button>
            <Button variant="ghost" as-child
                ><Link href="/admin/users">Cancel</Link></Button
            >
        </div>
    </form>
</template>
