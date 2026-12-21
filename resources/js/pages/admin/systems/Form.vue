<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { KeyIcon } from 'dafyn/vue';
import { ref } from 'vue';
import CopyStateIcon from '@/components/CopyStateIcon.vue';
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
        breadcrumbs: [
            { title: 'System directory', href: appUrl('/admin/systems') },
        ],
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
        has_sso_secret: boolean;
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
    ssoPublicKey?: string | null;
    signInProblems?: {
        id: number;
        at: string | null;
        employee: string | null;
        reported_by: 'system' | 'cpsu_one' | null;
        title: string;
        explanation: string;
    }[];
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
        ? form.put(appUrl(`/admin/systems/${props.system.id}`), {
              preserveScroll: true,
          })
        : form.post(appUrl('/admin/systems'));

const grant = () =>
    accessForm.post(appUrl(`/admin/systems/${props.system!.id}/access`), {
        preserveScroll: true,
        onSuccess: () => accessForm.reset(),
    });

// The server flashes the new secret once; it is kept only in this page's memory until the admin leaves.
const newSecret = ref<string | null>(null);
const { copy, copied } = useClipboard();
const { copy: copyKey, copied: copiedKey } = useClipboard();

const generateSecret = (done: () => void) =>
    router.post(
        appUrl(`/admin/systems/${props.system!.id}/sso-secret`),
        {},
        {
            preserveScroll: true,
            onFlash: (flash) => {
                newSecret.value = (flash.ssoSecret as string) ?? null;
            },
            onFinish: done,
        },
    );

const removeSecret = (done: () => void) =>
    router.delete(appUrl(`/admin/systems/${props.system!.id}/sso-secret`), {
        preserveScroll: true,
        onSuccess: () => (newSecret.value = null),
        onFinish: done,
    });

const revoke = (userId: number, done: () => void) =>
    router.delete(
        appUrl(`/admin/systems/${props.system!.id}/access/${userId}`),
        {
            preserveScroll: true,
            onFinish: done,
        },
    );
</script>

<template>
    <Head :title="system ? `Manage ${system.name}` : 'Register system'" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-8 px-4 py-6 md:px-6">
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
                        "Secure link" opens the system in a new tab. "CPSU ONE
                        sign-in" opens it inside CPSU ONE's in-app tab once the
                        system allows CPSU ONE to frame it
                        (docs/integration-kit, Part A); employees use the
                        system's own login there, or are signed in with one
                        click if the system installed Part B.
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
                    ><Link :href="appUrl('/admin/systems')">Back</Link></Button
                >
            </div>
        </form>

        <section v-if="system" class="flex flex-col gap-4">
            <Heading
                variant="small"
                title="One-click sign-in (optional)"
                description="If the system installed one-click sign-in (Part B), its .env needs only the code below. It fetches CPSU ONE's public key by itself from /sso/public-key.pem; the key can check CPSU ONE's links but cannot make them."
            />

            <div
                v-if="ssoPublicKey"
                class="flex flex-col gap-2 rounded-2xl bg-muted/60 p-4 text-sm"
            >
                <p>
                    <code class="font-mono"
                        >CPSU_ONE_SYSTEM_CODE={{
                            system.code.toUpperCase()
                        }}</code
                    >
                </p>
                <p class="text-xs text-muted-foreground">
                    Only for local testing, or a server that cannot reach CPSU
                    ONE:
                </p>
                <div class="flex items-center gap-2">
                    <code
                        class="max-h-20 min-w-0 flex-1 overflow-y-auto rounded-md bg-background px-3 py-2 font-mono text-xs break-all"
                        >CPSU_ONE_PUBLIC_KEY={{ ssoPublicKey }}</code
                    >
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        :aria-label="
                            copiedKey ? 'Copied' : 'Copy public key line'
                        "
                        @click="copyKey(`CPSU_ONE_PUBLIC_KEY=${ssoPublicKey}`)"
                    >
                        <CopyStateIcon :copied="!!copiedKey" />
                    </Button>
                </div>
            </div>
            <p v-else class="rounded-2xl bg-muted/60 p-4 text-sm">
                CPSU ONE has no sign-in key yet. On the CPSU ONE server run
                <code class="font-mono">php artisan cpsu:sso-keys</code> once;
                the public key then appears here.
            </p>

            <p
                v-if="system.has_sso_secret"
                role="note"
                class="rounded-2xl bg-gold/20 p-4 text-sm"
            >
                This system has a shared secret, so CPSU ONE sends it the older
                secret links and the public key above is not used. Its .env then
                needs
                <code class="font-mono">CPSU_ONE_SSO_SECRET</code> and the older
                receiver code. To use the public key instead, click
                <strong>Remove secret</strong> below.
            </p>
            <p v-else class="text-xs text-muted-foreground">
                Older systems that use a shared secret instead (one per system)
                can still get one below.
            </p>

            <div
                v-if="newSecret"
                class="flex flex-col gap-3 rounded-2xl bg-brand-soft p-4"
                role="status"
            >
                <p class="text-sm font-medium">
                    New secret for {{ system.code }}. Copy it now: it will not
                    be shown again.
                </p>
                <div class="flex items-center gap-2">
                    <code
                        class="min-w-0 flex-1 rounded-md bg-background px-3 py-2 font-mono text-xs break-all"
                        >{{ newSecret }}</code
                    >
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        :aria-label="copied ? 'Copied' : 'Copy secret'"
                        @click="copy(newSecret)"
                    >
                        <CopyStateIcon :copied="!!copied" />
                    </Button>
                </div>
                <p class="text-xs text-muted-foreground">
                    On the system's server:
                    <code class="font-mono">CPSU_ONE_SSO_SECRET=…</code>, then
                    <code class="font-mono">php artisan config:clear</code>.
                    Send it privately, never in a group chat.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <ConfirmAction
                    :title="
                        system.has_sso_secret
                            ? 'Replace the SSO secret?'
                            : 'Generate an SSO secret?'
                    "
                    :description="
                        system.has_sso_secret
                            ? `The old secret is deleted and stops working at once; only the new one is used. One-click sign-in to ${system.name} fails until its server has the new one.`
                            : `A new secret for ${system.name} will be shown once for you to copy.`
                    "
                    :confirm-label="
                        system.has_sso_secret ? 'Replace secret' : 'Generate'
                    "
                    @confirm="generateSecret"
                >
                    <Button type="button" variant="outline">
                        <KeyIcon />
                        {{
                            system.has_sso_secret
                                ? 'Replace SSO secret'
                                : 'Generate SSO secret'
                        }}
                    </Button>
                </ConfirmAction>
                <ConfirmAction
                    v-if="system.has_sso_secret"
                    title="Remove the secret?"
                    :description="`CPSU ONE then signs links to ${system.name} with its public key (aud + cpsu_sig) instead of the secret. Only do this once the system runs the new kit.`"
                    confirm-label="Remove secret"
                    @confirm="removeSecret"
                >
                    <Button type="button" variant="outline">
                        Remove secret
                    </Button>
                </ConfirmAction>
                <span class="text-sm text-muted-foreground">
                    {{
                        system.has_sso_secret
                            ? 'A secret is set.'
                            : "No secret: employees use the system's own login (normal)."
                    }}
                </span>
            </div>
        </section>

        <section
            v-if="system && system.integration_method === 'cpsu_one'"
            class="flex flex-col gap-4"
        >
            <Heading
                variant="small"
                title="One-click sign-in problems"
                description="The last 20 times an employee was not signed in automatically, and why. Systems with the integration kit report these; CPSU ONE adds its own."
            />
            <ul v-if="signInProblems?.length" class="flex flex-col gap-2">
                <li
                    v-for="p in signInProblems"
                    :key="p.id"
                    class="flex flex-col gap-1 rounded-2xl bg-muted/60 p-4 text-sm"
                >
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-x-3"
                    >
                        <p class="font-medium">{{ p.title }}</p>
                        <time
                            v-if="p.at"
                            :datetime="p.at"
                            class="text-xs text-muted-foreground"
                            >{{ new Date(p.at).toLocaleString() }}</time
                        >
                    </div>
                    <p v-if="p.employee" class="text-xs text-muted-foreground">
                        {{ p.employee }} ·
                        {{
                            p.reported_by === 'cpsu_one'
                                ? 'found by CPSU ONE'
                                : `reported by ${system.code}`
                        }}
                    </p>
                    <p>{{ p.explanation }}</p>
                </li>
            </ul>
            <p v-else class="rounded-2xl bg-muted/60 p-4 text-sm">
                No problems recorded. If employees still land on the login page,
                the system may not have the integration kit's reporting yet, or
                it cannot reach CPSU ONE to report.
            </p>
        </section>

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
