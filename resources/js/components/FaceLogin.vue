<script setup lang="ts">
import {
    CameraOffIcon as CameraOff,
    FaceScanIcon as FaceScan,
} from 'dafyn/vue';
import { computed, nextTick, onBeforeUnmount, ref, useTemplateRef } from 'vue';
import FaceScanFrame from '@/components/FaceScanFrame.vue';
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
const cameraOn = ref(false);
const video = useTemplateRef<HTMLVideoElement>('video');

let stream: MediaStream | null = null;
let run = 0;

const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

const stop = () => {
    run++;
    scanning.value = false;
    cameraOn.value = false;
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
};

const close = () => {
    stop();
    open.value = false;
    error.value = null;
};

onBeforeUnmount(stop);

const frameState = computed(() =>
    signingIn.value
        ? 'success'
        : error.value
          ? 'error'
          : scanning.value
            ? 'scanning'
            : 'idle',
);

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
    signingIn.value = false;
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
        // The panel mounts after the button's leave transition: wait for its video element.
        await nextTick();
        for (let i = 0; !video.value && i < 60 && mine === run; i++)
            await wait(16);
        if (mine !== run) return;
        video.value!.srcObject = s;
        await video.value!.play();
        cameraOn.value = true;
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
                    // Keep the last frame under the check while the next page loads;
                    // the camera turns off when this page unloads.
                    run++;
                    scanning.value = false;
                    signingIn.value = true;
                    status.value = 'Recognized. Signing you in…';
                    video.value?.pause();
                    window.location.assign(
                        data.redirect ?? appUrl('/dashboard'),
                    );
                    return;
                }

                // Too many tries for now: wait as long as the server asks (Retry-After), then keep looking.
                if (res.status === 429) {
                    const seconds = Math.min(
                        30,
                        Math.max(
                            1,
                            Number(res.headers.get('Retry-After')) || 5,
                        ),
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
    <Transition
        mode="out-in"
        enter-active-class="transition duration-300 ease-out motion-reduce:transition-none"
        enter-from-class="translate-y-1 scale-[0.97] opacity-0"
        leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
        leave-to-class="scale-[0.98] opacity-0"
    >
        <button
            v-if="!open"
            type="button"
            class="group relative flex h-12 w-full items-center justify-center rounded-xl border bg-background px-12 font-semibold shadow-xs transition hover:border-primary/40 hover:bg-brand-soft/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.99]"
            @click="start"
        >
            <span
                class="absolute left-3 grid size-7 place-items-center overflow-hidden rounded-lg bg-brand-soft text-primary"
                aria-hidden="true"
            >
                <FaceScan
                    class="size-5 transition-transform duration-300 group-hover:scale-110"
                />
                <!-- A small scan line on hover hints at what happens next -->
                <span
                    class="face-btn-scan absolute inset-x-1 top-0 h-0.5 rounded-full bg-primary opacity-0 group-hover:opacity-100"
                />
            </span>
            Sign in with your face
        </button>

        <div
            v-else
            class="grid gap-3 overflow-hidden rounded-2xl border bg-background p-3 shadow-sm"
        >
            <div
                class="relative mx-auto aspect-[3/4] w-full max-w-72 overflow-hidden rounded-xl bg-linear-to-b from-neutral-800 to-black"
            >
                <video
                    ref="video"
                    class="size-full -scale-x-100 object-cover transition-opacity duration-500"
                    :class="cameraOn || signingIn ? 'opacity-100' : 'opacity-0'"
                    playsinline
                    muted
                    aria-label="Camera preview"
                />

                <!-- The camera did not start: nothing to frame -->
                <div
                    v-if="error && !cameraOn"
                    class="absolute inset-0 grid place-items-center"
                    aria-hidden="true"
                >
                    <CameraOff class="size-10 text-white/50" />
                </div>
                <FaceScanFrame
                    v-else
                    :state="frameState"
                    class="absolute! inset-[13%_16%]"
                />

                <!-- Status over the preview, like a viewfinder (the same text is announced below) -->
                <div
                    class="pointer-events-none absolute inset-x-0 bottom-0 flex justify-center bg-linear-to-t from-black/70 to-transparent px-3 pt-10 pb-3"
                    aria-hidden="true"
                >
                    <Transition
                        mode="out-in"
                        enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
                        enter-from-class="translate-y-1 opacity-0"
                        leave-active-class="transition duration-100 ease-in motion-reduce:transition-none"
                        leave-to-class="opacity-0"
                    >
                        <span
                            :key="
                                signingIn
                                    ? 'ok'
                                    : error
                                      ? 'err'
                                      : scanning
                                        ? 'scan'
                                        : 'open'
                            "
                            class="flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium text-white backdrop-blur"
                            :class="
                                signingIn
                                    ? 'bg-green-600/85'
                                    : error
                                      ? 'bg-red-600/80'
                                      : 'bg-black/50'
                            "
                        >
                            <span
                                v-if="scanning"
                                class="size-1.5 shrink-0 rounded-full bg-gold motion-safe:animate-pulse"
                            />
                            {{
                                signingIn
                                    ? 'Recognized'
                                    : error
                                      ? 'Stopped'
                                      : scanning
                                        ? 'Scanning…'
                                        : 'Starting camera…'
                            }}
                        </span>
                    </Transition>
                </div>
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
                class="flex min-h-5 items-center justify-center gap-2 text-center text-sm text-muted-foreground"
            >
                <Spinner v-if="signingIn" class="size-4" />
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
    </Transition>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .group:hover .face-btn-scan {
        animation: face-btn-scan 1.2s ease-in-out infinite;
    }
}
@keyframes face-btn-scan {
    0% {
        translate: 0 2px;
    }
    50% {
        translate: 0 24px;
    }
    100% {
        translate: 0 2px;
    }
}
</style>
