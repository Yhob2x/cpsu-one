<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Form, Head, usePage } from '@inertiajs/vue3';
import { ChevronRightIcon, ShieldCheckIcon } from 'dafyn/vue';
import { useEventListener } from '@vueuse/core';
import { computed, ref } from 'vue';
import AlertError from '@/components/AlertError.vue';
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
        description: 'Sign in with your CPSU Google account to continue.',
    },
});

const props = defineProps<{
    status?: string;
    canResetPassword: boolean;
    googleLogin: boolean;
    // Break-glass for administrators (/login?password=1), or Google is not configured.
    passwordLogin: boolean;
}>();

// A failed Google sign-in redirects back with errors.email; the toast fades, so keep it on the card too.
const page = usePage();
const googleError = computed(() =>
    props.passwordLogin ? undefined : page.props.errors?.email,
);

// Full-page navigation to Google: show progress and block a second click while the browser leaves.
const redirecting = ref(false);
// The browser's back button can restore this page from cache with the spinner still on.
useEventListener(window, 'pageshow', () => (redirecting.value = false));

// Face sign-in is a passkey: the phone's own Face ID / fingerprint check, which a photo cannot fool.
const faceLabel = 'Sign in with your face';
const faceLoadingLabel = 'Waiting for Face ID…';
const faceHint =
    'Uses this device’s Face ID or fingerprint. Set it up once in Settings → Security.';
</script>

<template>
    <Head title="Sign in" />

    <p
        v-if="status"
        role="status"
        class="rounded-xl bg-brand-soft px-4 py-3 text-center text-sm font-medium text-primary"
    >
        {{ status }}
    </p>

    <AlertError
        v-if="googleError"
        :errors="[googleError]"
        title="We couldn't sign you in."
    />

    <template v-if="googleLogin">
        <a
            :href="appUrl('/auth/google/redirect')"
            :aria-disabled="redirecting"
            :aria-busy="redirecting"
            class="group relative flex h-12 w-full items-center justify-center rounded-xl border bg-background px-12 font-semibold shadow-xs transition hover:border-primary/40 hover:bg-brand-soft/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.99] aria-disabled:pointer-events-none aria-disabled:opacity-70"
            @click="redirecting = true"
        >
            <Spinner v-if="redirecting" class="absolute left-4 size-5" />
            <!-- Google's own multicolour mark; its colours are fixed by Google's brand rules. -->
            <svg
                v-else
                class="absolute left-4 size-5"
                viewBox="0 0 48 48"
                aria-hidden="true"
            >
                <path
                    fill="#FFC107"
                    d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.4-.4-3.5z"
                />
                <path
                    fill="#FF3D00"
                    d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"
                />
                <path
                    fill="#4CAF50"
                    d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"
                />
                <path
                    fill="#1976D2"
                    d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"
                />
            </svg>
            {{ redirecting ? 'Opening Google…' : 'Sign in with Google' }}
            <ChevronRightIcon
                class="absolute right-4 size-5 text-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-primary"
                aria-hidden="true"
            />
        </a>

        <PasskeyVerify
            icon="face"
            :label="faceLabel"
            :loading-label="faceLoadingLabel"
            :hint="faceHint"
            separator=""
        />

        <div
            v-if="!passwordLogin"
            class="flex items-center gap-3 rounded-xl bg-brand-soft p-4"
        >
            <span
                class="grid size-9 shrink-0 place-items-center rounded-full bg-card text-primary"
                aria-hidden="true"
            >
                <ShieldCheckIcon variant="solid" class="size-5" />
            </span>
            <p class="text-sm text-muted-foreground">
                <span class="block font-semibold text-foreground">
                    Use your
                    <span class="text-primary">@cpsu.edu.ph</span> account.
                </span>
                Only CPSU employees with an active HRIS record can access this
                application.
            </p>
        </div>

        <div
            v-else
            class="flex items-center gap-2 text-xs text-muted-foreground uppercase"
        >
            <span class="h-px flex-1 bg-border" aria-hidden="true" />
            Administrators
            <span class="h-px flex-1 bg-border" aria-hidden="true" />
        </div>
    </template>

    <template v-if="passwordLogin">
        <!-- With Google on, the face button already sits under it. -->
        <PasskeyVerify
            v-if="!googleLogin"
            icon="face"
            :label="faceLabel"
            :loading-label="faceLoadingLabel"
            :hint="faceHint"
            separator="Or sign in with your email"
        />

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="grid gap-5"
        >
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    v-focus="!googleLogin"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="name@cpsu.edu.ph"
                    class="h-11"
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
                        Forgot password?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="h-11"
                />
                <InputError for="password" :message="errors.password" />
            </div>

            <Label for="remember" class="flex w-fit items-center gap-2.5">
                <Checkbox id="remember" name="remember" />
                Remember me
            </Label>

            <Button
                type="submit"
                class="h-11 w-full"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                {{ processing ? 'Signing in…' : 'Sign in' }}
            </Button>
        </Form>

        <p class="text-center text-xs text-muted-foreground">
            Accounts are provided by the CPSU ONE administrators. There is no
            self-registration.
        </p>
    </template>
</template>
