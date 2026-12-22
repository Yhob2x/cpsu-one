<script setup lang="ts">
import { appUrl } from '@/lib/url';
import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { usePasskeyVerify } from '@laravel/passkeys/vue';
import { FaceScanIcon as FaceScan, KeyIcon as KeyRound } from 'dafyn/vue';
import {
    index as loginOptions,
    store as login,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyLoginController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';

type Props = {
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    label?: string;
    loadingLabel?: string;
    // Empty string: no separator line under the button.
    separator?: string;
    // 'face': the phone's Face ID / fingerprint sign-in, shown with a face icon on the login page.
    icon?: 'key' | 'face';
    hint?: string;
};

const props = defineProps<Props>();

// Default to Wayfinder's login routes, not the package's: those are root-relative ('/passkeys/login'),
// so under a subfolder (is.cpsu.edu.ph/cpsu-one) they hit the domain root and 404.
const routes = props.routes ?? { options: loginOptions(), submit: login() };

const { verify, isLoading, error, isSupported } = usePasskeyVerify({
    routes: {
        options: routes.options.url,
        submit: routes.submit.url,
    },
    onSuccess: (response) => {
        router.visit(response.redirect ?? appUrl('/dashboard'));
    },
});
</script>

<template>
    <div v-if="isSupported">
        <div class="grid gap-2">
            <Button
                type="button"
                variant="outline"
                :class="
                    props.icon === 'face'
                        ? 'h-12 w-full rounded-xl font-semibold'
                        : 'h-11 w-full'
                "
                @click="verify"
                :disabled="isLoading"
            >
                <Spinner v-if="isLoading" />
                <FaceScan v-else-if="props.icon === 'face'" class="size-5" />
                <KeyRound v-else class="h-4 w-4" />
                {{
                    isLoading
                        ? (props.loadingLabel ?? 'Authenticating...')
                        : (props.label ?? 'Sign in with a passkey')
                }}
            </Button>

            <p
                v-if="props.hint && !error"
                class="text-center text-xs text-muted-foreground"
            >
                {{ props.hint }}
            </p>

            <div v-if="error" class="text-center">
                <InputError :message="error" />
            </div>
        </div>

        <!-- Only top margin: both auth pages put this inside the card's gap-6 stack. -->
        <div v-if="props.separator !== ''" class="relative mt-6">
            <div class="absolute inset-0 flex items-center">
                <Separator class="w-full" />
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-card px-2 text-muted-foreground">
                    {{ props.separator ?? 'Or continue with email' }}
                </span>
            </div>
        </div>
    </div>
</template>
