<script setup lang="ts">
import { FaceScanIcon as FaceScan } from 'dafyn/vue';
import { nextTick, onBeforeUnmount, ref, useTemplateRef } from 'vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { appUrl } from '@/lib/url';

// Sign-in by face: one camera frame about every second to /auth/face (FaceID 1:N identify on the server)
// until it is recognized, refused, or about 20 seconds pass. The API key never reaches the browser.
const MAX_TRIES = 20;
const INTERVAL_MS = 900;

const open = ref(false);
const status = ref('');
const error = ref<string | null>(null);
const scanning = ref(false);
const signingIn = ref(false);
const video = useTemplateRef<HTMLVideoElement>('video');

let stream: MediaStream | null = null;
let run = 0;

const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

const stop = () => {
    run++;
    scanning.value = false;
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
};

const close = () => {
    stop();
    open.value = false;
    error.value = null;
};

onBeforeUnmount(stop);

/** A JPEG of the current frame, longest side at most 960 px (FaceID: max 2 MB). */
const frame = async (v: HTMLVideoElement): Promise<Blob | null> => {
    if (!v.videoWidth) return null;
    const scale = Math.min(1, 960 / Math.max(v.videoWidth, v.videoHeight));
    const c = document.createElement('canvas');
    c.width = Math.round(v.videoWidth * scale);
    c.height = Math.round(v.videoHeight * scale);
    c.getContext('2d')!.drawImage(v, 0, 0, c.width, c.height);

    return new Promise((r) => c.toBlob(r, 'image/jpeg', 0.85));
};

const wait = (ms: number) => new Promise((r) => setTimeout(r, ms));

// Stop for good: refused (admin, not registered), page expired, FaceID down. 429 only slows down (below).
const fatal = (status: number) =>
    [403, 404, 419].includes(status) || status >= 500;

const start = async () => {
    stop();
    const mine = run;
    open.value = true;
    error.value = null;
    status.value = 'Opening the camera…';

    if (!navigator.mediaDevices?.getUserMedia) {
        error.value =
            'This browser cannot open the camera here. Open CPSU ONE over HTTPS in Chrome or Safari.';
        return;
    }

    try {
        const s = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: 'user',
                width: { ideal: 1280 },
                height: { ideal: 720 },
            },
            audio: false,
        });
        if (mine !== run) {
            s.getTracks().forEach((t) => t.stop());
            return;
        }
        stream = s;
        await nextTick();
        video.value!.srcObject = s;
        await video.value!.play();
    } catch (e) {
        if (mine !== run) return;
        error.value =
            (e as DOMException).name === 'NotAllowedError'
                ? 'Camera access is blocked. Allow the camera for this site, then try again.'
                : 'The camera could not be opened. Close other apps using it, then try again.';
        return;
    }

    scanning.value = true;
    status.value = 'Look at the camera…';

    for (let i = 0; i < MAX_TRIES && mine === run; i++) {
        const started = Date.now();
        const blob = video.value ? await frame(video.value) : null;

        if (blob && mine === run) {
            const body = new FormData();
            body.append('image', blob, 'frame.jpg');

            try {
                const res = await fetch(appUrl('/auth/face'), {
                    method: 'POST',
                    body,
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-XSRF-TOKEN': xsrf(),
                    },
                });
                const data = await res.json().catch(() => ({}));
                if (mine !== run) return;

                if (res.ok && data.matched) {
                    signingIn.value = true;
                    status.value = 'Recognized. Signing you in…';
                    stop();
                    window.location.assign(
                        data.redirect ?? appUrl('/dashboard'),
                    );
                    return;
                }

                // Too many tries for now: wait as long as the server asks (Retry-After), then keep looking.
                if (res.status === 429) {
                    const seconds = Math.min(
                        30,
                        Math.max(1, Number(res.headers.get('Retry-After')) || 5),
                    );
                    status.value = `Too many tries. Trying again in ${seconds} s…`;
                    await wait(seconds * 1000);
                    continue;
                }

                if (fatal(res.status)) {
                    stop();
                    error.value =
                        res.status === 419
                            ? 'This page expired. Reload it and try again.'
                            : (data.message ??
                              'Face sign-in is not available right now. Sign in another way.');
                    return;
                }

                // 422: no face, blurry, too dark… keep trying and say why.
                status.value =
                    res.status === 422 && data.message
                        ? data.message
                        : 'Look at the camera…';
            } catch {
                if (mine !== run) return;
                status.value = 'Waiting for a connection…';
            }
        }

        await wait(Math.max(0, INTERVAL_MS - (Date.now() - started)));
    }

    if (mine !== run) return;
    stop();
    error.value =
        'We could not recognize you. Face the camera in good light and try again, or sign in another way.';
};
</script>

<template>
    <button
        v-if="!open"
        type="button"
        class="group relative flex h-12 w-full items-center justify-center rounded-xl border bg-background px-12 font-semibold shadow-xs transition hover:border-primary/40 hover:bg-brand-soft/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.99]"
        @click="start"
    >
        <FaceScan
            class="absolute left-4 size-5 text-primary"
            aria-hidden="true"
        />
        Sign in with your face
    </button>

    <div v-else class="grid gap-3 rounded-xl border bg-background p-3">
        <div
            class="relative mx-auto aspect-[3/4] w-full max-w-64 overflow-hidden rounded-lg bg-black"
        >
            <video
                ref="video"
                class="size-full -scale-x-100 object-cover"
                playsinline
                muted
                aria-label="Camera preview"
            />
            <div
                class="pointer-events-none absolute inset-[12%_14%] rounded-[50%] border-2 border-white/80"
                aria-hidden="true"
            />
        </div>

        <p
            v-if="error"
            role="alert"
            class="text-center text-sm font-medium text-destructive"
        >
            {{ error }}
        </p>
        <p
            v-else
            role="status"
            aria-live="polite"
            class="flex items-center justify-center gap-2 text-center text-sm text-muted-foreground"
        >
            <Spinner v-if="scanning || signingIn" class="size-4" />
            {{ status }}
        </p>

        <div class="flex gap-2">
            <Button
                v-if="error"
                type="button"
                class="h-10 flex-1"
                @click="start"
            >
                Try again
            </Button>
            <Button
                type="button"
                variant="ghost"
                class="h-10 flex-1"
                :disabled="signingIn"
                @click="close"
            >
                Cancel
            </Button>
        </div>
    </div>
</template>
