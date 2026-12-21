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
    layout: { breadcrumbs: [{ title: 'Roles', href: appUrl('/admin/users') }] },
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
        microsoft_email: string | null;
        teams_connected: boolean;
    };
    roles: { id: number; name: string; description: string | null }[];
    statuses: Options;
}>();

const form = useForm({
    status: props.user.status,
    role_ids: props.user.role_ids,
    microsoft_email: props.user.microsoft_email ?? '',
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
        @submit.prevent="form.put(appUrl(`/admin/users/${user.id}`))"
    >
        <Heading
            :title="user.name"
            description="Name, email, campus and office come from HRIS. Here you change CPSU ONE access and the Teams account; changes are recorded in the audit log."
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

        <div class="grid max-w-md gap-2">
            <Label for="microsoft_email">Microsoft 365 account (Teams)</Label>
            <Input
                id="microsoft_email"
                v-model="form.microsoft_email"
                type="email"
                autocomplete="off"
                placeholder="name@cpsu.edu.ph"
                aria-describedby="microsoft_email-help"
            />
            <p id="microsoft_email-help" class="text-xs text-muted-foreground">
                Set automatically by the person's first Teams sign-in in
                Messages. Clear it to make them sign in again.
                {{
                    user.teams_connected
                        ? 'Teams is connected now; changing this disconnects it.'
                        : 'Teams is not connected yet.'
                }}
            </p>
            <InputError :message="form.errors.microsoft_email" />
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
                ><Link :href="appUrl('/admin/users')">Cancel</Link></Button
            >
        </div>
    </form>
</template>
