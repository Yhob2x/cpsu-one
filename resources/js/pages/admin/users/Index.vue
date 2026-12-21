<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { UsersIcon as Users } from 'dafyn/vue';
import EmptyState from '@/components/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Roles', href: appUrl('/admin/users') }] },
});

defineProps<{
    accounts: {
        id: number;
        name: string;
        email: string;
        status: string;
        roles: string[];
    }[];
}>();

const find = useForm({ email: '' });
</script>

<template>
    <Head title="Roles" />

    <div
        class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-8 px-4 py-6 md:px-6"
    >
        <Heading
            title="Roles"
            description="Who can manage CPSU ONE. Employee information comes from HRIS; an account exists once the person has signed in with their CPSU Google account."
        />

        <form
            class="flex flex-col gap-2"
            @submit.prevent="find.post(appUrl('/admin/users/find'))"
        >
            <Label for="find-email">Give someone a role</Label>
            <div class="flex flex-wrap gap-2">
                <Input
                    id="find-email"
                    v-model="find.email"
                    type="email"
                    required
                    placeholder="name@cpsu.edu.ph"
                    class="max-w-sm"
                    autocomplete="off"
                />
                <Button type="submit" :disabled="find.processing"
                    >Find account</Button
                >
            </div>
            <InputError for="find-email" :message="find.errors.email" />
        </form>

        <section class="flex flex-col gap-4">
            <Heading
                variant="small"
                title="People with admin roles"
                description="Everyone else has the basic Employee role."
            />
            <ul
                v-if="accounts.length"
                class="stagger divide-y rounded-2xl border"
            >
                <li
                    v-for="a in accounts"
                    :key="a.id"
                    class="flex flex-wrap items-center gap-4 px-4 py-3"
                >
                    <div class="min-w-0 flex-1">
                        <div class="font-medium">{{ a.name }}</div>
                        <div class="text-xs break-all text-muted-foreground">
                            {{ a.email }} · {{ a.roles.join(', ') }}
                        </div>
                    </div>
                    <StatusBadge :status="a.status" />
                    <Link
                        :href="appUrl(`/admin/users/${a.id}/edit`)"
                        class="inline-flex min-h-10 items-center justify-center rounded-md px-2 text-primary underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:min-h-12 pointer-coarse:min-w-12"
                        >Edit<span class="sr-only"> {{ a.name }}</span></Link
                    >
                </li>
            </ul>
            <EmptyState v-else :icon="Users" title="No one has an admin role" />
        </section>
    </div>
</template>
