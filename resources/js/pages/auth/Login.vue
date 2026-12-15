<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import PasskeyVerify from '@/components/PasskeyVerify.vue';

defineOptions({
    layout: {
        title: 'Sign in to CPSU ONE',
        description: 'Use your CPSU employee account.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    googleLogin: boolean;
    // Sent by the server only in the local environment.
    demoAccounts: {
        email: string;
        name: string;
        roles: string;
        active: boolean;
        password: string;
    }[];
}>();
</script>

<template>
    <Head title="Sign in" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-medium text-primary"
    >
        {{ status }}
    </div>

    <template v-if="googleLogin">
        <!-- Full page navigation: Google's sign-in page cannot load through Inertia. -->
        <Button as="a" href="/auth/google/redirect" class="w-full" size="lg">
            Sign in with your CPSU Google account
        </Button>
        <p class="my-4 text-center text-xs text-muted-foreground">
            or use your CPSU ONE password
        </p>
    </template>

    <PasskeyVerify />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    v-focus="!googleLogin"
                    autocomplete="email"
                    placeholder="name@cpsu.edu.ph"
                />
                <InputError for="email" :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Password</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                    >
                        Forgot your password?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Password"
                />
                <InputError for="password" :message="errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <Label for="remember" class="flex items-center space-x-4">
                    <Checkbox id="remember" name="remember" />
                    <span>Remember me</span>
                </Label>
            </div>

            <Button
                type="submit"
                class="mt-4 w-full"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                Sign in
            </Button>
        </div>

        <p class="text-center text-sm text-muted-foreground">
            Accounts are provided to CPSU employees by the CPSU ONE
            administrators. There is no self-registration.
        </p>
    </Form>

    <section
        v-if="demoAccounts.length"
        aria-labelledby="demo-heading"
        class="mt-8 rounded-xl border border-dashed border-amber-500/60 p-4"
    >
        <h2 id="demo-heading" class="text-sm font-semibold">
            Demo accounts (local development only)
        </h2>
        <p class="mb-4 text-xs text-muted-foreground">
            Sample data. Click to sign in; never available in production.
        </p>
        <div class="grid gap-2">
            <Form
                v-for="account in demoAccounts"
                :key="account.email"
                v-bind="store.form()"
                v-slot="{ processing }"
            >
                <input type="hidden" name="email" :value="account.email" />
                <input
                    type="hidden"
                    name="password"
                    :value="account.password"
                />
                <Button
                    type="submit"
                    variant="outline"
                    class="h-auto w-full justify-between gap-4 py-2 text-left whitespace-normal"
                    :disabled="processing"
                >
                    <span class="flex min-w-0 flex-col">
                        <span class="font-medium">{{ account.name }}</span>
                        <span class="text-xs text-muted-foreground">
                            {{ account.roles || 'No role' }}
                        </span>
                    </span>
                    <span
                        v-if="!account.active"
                        class="shrink-0 text-xs text-destructive"
                    >
                        Inactive: login refused
                    </span>
                </Button>
            </Form>
        </div>
    </section>
</template>
