<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Sign in to CPSU ONE',
        description: 'Use your CPSU Google account.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    googleLogin: boolean;
    // Break-glass for administrators (/login?password=1), or Google is not configured.
    passwordLogin: boolean;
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
        <p
            v-if="!passwordLogin"
            class="mt-6 text-center text-sm text-muted-foreground"
        >
            Use your @cpsu.edu.ph account. Your HRIS record must be active.
        </p>
        <p v-else class="my-4 text-center text-xs text-muted-foreground">
            or, for administrators, use a CPSU ONE password
        </p>
    </template>

    <template v-if="passwordLogin">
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
        </Form>
    </template>

    <p class="mt-6 text-center text-sm text-muted-foreground">
        Accounts are provided to CPSU employees by the CPSU ONE administrators.
        There is no self-registration.
    </p>
</template>
