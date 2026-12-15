<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import ConfirmAction from '@/components/ConfirmAction.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Options } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'System Directory', href: '/admin/systems' }],
    },
});

const props = defineProps<{
    system?: {
        id: number;
        code: string;
        name: string;
        description: string | null;
        category: string | null;
        url: string;
        icon: string | null;
        access_type: string;
        status: string;
        integration_method: string;
        is_visible: boolean;
    };
    authorizedUsers?: {
        id: number;
        name: string;
        email: string;
        granted_at: string | null;
    }[];
    categories: string[];
    accessTypes: Options;
    statuses: Options;
    integrationMethods: Options;
}>();

const form = useForm({
    code: props.system?.code ?? '',
    name: props.system?.name ?? '',
    description: props.system?.description ?? '',
    category: props.system?.category ?? '',
    url: props.system?.url ?? '',
    icon: props.system?.icon ?? '',
    access_type: props.system?.access_type ?? 'assigned',
    status: props.system?.status ?? 'active',
    integration_method: props.system?.integration_method ?? 'link',
    is_visible: props.system?.is_visible ?? true,
});

const accessForm = useForm({ email: '' });

const submit = () =>
    props.system
        ? form.put(`/admin/systems/${props.system.id}`, {
              preserveScroll: true,
          })
        : form.post('/admin/systems');

const grant = () =>
    accessForm.post(`/admin/systems/${props.system!.id}/access`, {
        preserveScroll: true,
        onSuccess: () => accessForm.reset(),
    });

const revoke = (userId: number, done: () => void) =>
    router.delete(`/admin/systems/${props.system!.id}/access/${userId}`, {
        preserveScroll: true,
        onFinish: done,
    });
</script>

<template>
    <Head :title="system ? `Manage ${system.name}` : 'Register system'" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-10 p-4 md:p-6">
        <form
            data-mark-required
            class="flex flex-col gap-6"
            @submit.prevent="submit"
        >
            <Heading
                :title="system ? system.name : 'Register a university system'"
                description="The URL is never shown to employees directly: launches go through CPSU ONE so they can be authorized and logged."
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="code">System code</Label>
                    <Input
                        id="code"
                        v-model="form.code"
                        required
                        placeholder="e.g. HRIS"
                    />
                    <InputError for="code" :message="form.errors.code" />
                </div>
                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input id="name" v-model="form.name" required />
                    <InputError for="name" :message="form.errors.name" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="url">Application URL</Label>
                    <Input
                        id="url"
                        v-model="form.url"
                        type="url"
                        required
                        placeholder="Full address, starting with https"
                    />
                    <InputError for="url" :message="form.errors.url" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="description">Description</Label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="3"
                        class="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    />
                    <InputError
                        for="description"
                        :message="form.errors.description"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="category">Category</Label>
                    <Input
                        id="category"
                        v-model="form.category"
                        list="category-options"
                    />
                    <datalist id="category-options">
                        <option v-for="c in categories" :key="c" :value="c" />
                    </datalist>
                    <InputError
                        for="category"
                        :message="form.errors.category"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="icon">Icon</Label>
                    <NativeSelect id="icon" v-model="form.icon">
                        <option value="">Default</option>
                        <option value="users">Users</option>
                        <option value="graduation-cap">Graduation cap</option>
                        <option value="shopping-cart">Shopping cart</option>
                        <option value="file-search">File search</option>
                        <option value="package">Package</option>
                        <option value="ticket">Ticket</option>
                    </NativeSelect>
                </div>
                <div class="grid gap-2">
                    <Label for="integration_method">Integration method</Label>
                    <NativeSelect
                        id="integration_method"
                        v-model="form.integration_method"
                    >
                        <option
                            v-for="(label, value) in integrationMethods"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </NativeSelect>
                    <p class="text-xs text-muted-foreground">
                        "Secure link" opens the system's own login. "CPSU ONE
                        sign-in" signs the employee in directly once the
                        system's secret is in CPSU_SYSTEM_SSO_SECRETS and the
                        system has its cpsu-one-sso route (docs/07). The others
                        only record the agreed method.
                    </p>
                </div>
                <div class="grid gap-2">
                    <Label for="access_type">Who can open it</Label>
                    <NativeSelect id="access_type" v-model="form.access_type">
                        <option
                            v-for="(label, value) in accessTypes"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </NativeSelect>
                </div>
                <div class="grid gap-2">
                    <Label for="status">Status</Label>
                    <NativeSelect id="status" v-model="form.status">
                        <option
                            v-for="(label, value) in statuses"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </NativeSelect>
                </div>
                <label
                    class="flex items-center gap-2 text-sm sm:col-span-2 pointer-coarse:min-h-12"
                >
                    <input
                        v-model="form.is_visible"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    Show in the employee directory
                </label>
            </div>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="form.processing">{{
                    system ? 'Save changes' : 'Register system'
                }}</Button>
                <Button variant="ghost" as-child
                    ><Link href="/admin/systems">Back</Link></Button
                >
            </div>
        </form>

        <section v-if="system" class="flex flex-col gap-4">
            <Heading
                variant="small"
                title="Assigned employees"
                :description="
                    form.access_type === 'all_employees'
                        ? 'This system is open to all employees, so individual assignments are not needed.'
                        : 'Only these employees see and can open this system.'
                "
            />

            <form
                class="flex flex-col gap-2 sm:flex-row sm:items-start"
                @submit.prevent="grant"
            >
                <div class="grid flex-1 gap-1">
                    <Label for="grant-email" class="sr-only"
                        >Employee email</Label
                    >
                    <Input
                        id="grant-email"
                        v-model="accessForm.email"
                        type="email"
                        placeholder="employee email"
                        required
                    />
                    <InputError
                        for="grant-email"
                        :message="accessForm.errors.email"
                    />
                </div>
                <Button
                    type="submit"
                    variant="outline"
                    :disabled="accessForm.processing"
                    >Grant access</Button
                >
            </form>

            <ul
                v-if="authorizedUsers?.length"
                class="divide-y rounded-xl border"
            >
                <li
                    v-for="u in authorizedUsers"
                    :key="u.id"
                    class="flex items-center justify-between gap-2 px-4 py-2 text-sm"
                >
                    <span>
                        {{ u.name }}
                        <span class="text-muted-foreground"
                            >({{ u.email }})</span
                        >
                    </span>
                    <ConfirmAction
                        title="Revoke access"
                        :description="`${u.name} will no longer see or open ${system.name} from CPSU ONE.`"
                        confirm-label="Revoke"
                        @confirm="(done) => revoke(u.id, done)"
                    >
                        <Button
                            variant="ghost"
                            size="sm"
                            class="text-destructive"
                            >Revoke</Button
                        >
                    </ConfirmAction>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                No employees assigned.
            </p>
        </section>
    </div>
</template>
