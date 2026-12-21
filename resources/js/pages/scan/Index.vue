<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    CameraOffIcon as CameraOff,
    FaceScanIcon as FaceScan,
    QrCodeIcon as QrCode,
} from 'dafyn/vue';
import { onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Scan', href: '/scan' }],
        hideMobileHeader: true,
    },
});

const props = defineProps<{ faceEnabled: boolean }>();

type Mode = 'qr' | 'face';
type FaceResult = {
    matched: boolean;
    name: string | null;
    employee_id: string | null;
    confidence: number | null;
};

const modes = [
    { value: 'qr' as const, label: 'My QR', icon: QrCode },
    { value: 'face' as const, label: 'Face', icon: FaceScan },
];

// QR mode shows the employee's own QR in the frame (no camera); only Face mode opens the camera.
const mode = ref<Mode>('qr');
const result = ref<FaceResult | null>(null);
const video = useTemplateRef<HTMLVideoElement>('video');

// --- Front camera, Face mode only. ---
let stream: MediaStream | null = null;
let startId = 0; // a newer start (mode switch, retry) wins over a slower older one
const cameraError = ref<string | null>(null);
const cameraReady = ref(false);

const stopCamera = () => {
    startId++;
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
    cameraReady.value = false;
};

const startCamera = async () => {
    stopCamera();
    cameraError.value = null;
    const run = startId;
    if (!navigator.mediaDevices?.getUserMedia) {
        cameraError.value =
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
        if (run !== startId || !video.value) {
            s.getTracks().forEach((t) => t.stop());
            return;
        }
        stream = s;
        video.value.srcObject = s;
        await video.value.play();
        cameraReady.value = true;
    } catch (e) {
        if (run !== startId) return;
        cameraError.value =
            (e as DOMException).name === 'NotAllowedError'
                ? 'Camera access is blocked. Allow the camera for this site in your browser settings, then try again.'
                : 'The camera could not be opened. Close other apps using it, then try again.';
    }
};

// --- My QR: same data as the QR card (/my/qr: employee ID only), loaded once. ---
type Qr = { employee_id: string; name: string; svg: string };
const qr = ref<Qr | null>(null);
const qrError = ref<string | null>(null);

const loadQr = async () => {
    if (qr.value) return;
    qrError.value = null;
    try {
        const res = await fetch('/my/qr', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok) qr.value = data;
        else
            qrError.value =
                data.message ?? 'Your QR code could not be loaded. Try again.';
    } catch {
        qrError.value =
            'Your QR code could not be loaded. Check your connection.';
    }
};

const showMode = (m: Mode) => {
    result.value = null;
    if (m === 'face') {
        startCamera();
    } else {
        stopCamera();
        cameraError.value = null;
        loadQr();
    }
};

const corners = [
    '-top-1 -left-1 rounded-tl-3xl border-t-4 border-l-4',
    '-top-1 -right-1 rounded-tr-3xl border-t-4 border-r-4',
    '-bottom-1 -left-1 rounded-bl-3xl border-b-4 border-l-4',
    '-right-1 -bottom-1 rounded-br-3xl border-r-4 border-b-4',
];

onMounted(() => showMode(mode.value));
onBeforeUnmount(stopCamera);
watch(mode, showMode);

// --- Face check: one still frame to the server, which calls the face recognition API. ---
const checking = ref(false);
const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

const capture = async () => {
    const v = video.value;
    if (!v || !stream || checking.value) return;
    checking.value = true;
    try {
        const still = document.createElement('canvas');
        still.width = v.videoWidth;
        still.height = v.videoHeight;
        still.getContext('2d')!.drawImage(v, 0, 0);
        const blob = await new Promise<Blob | null>((r) =>
            still.toBlob(r, 'image/jpeg', 0.9),
        );
        if (!blob) throw new Error('capture failed');

        const body = new FormData();
        body.append('photo', blob, 'face.jpg');
        const res = await fetch('/scan/face', {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok) result.value = data;
        else toast.error(data.message ?? 'The face check failed. Try again.');
    } catch {
        toast.error('The face check failed. Check your connection.');
    } finally {
        checking.value = false;
    }
};
</script>

<template>
    <Head title="Scan" />
    <div class="mx-auto w-full max-w-7xl md:px-6">
        <!-- Phones: full screen behind the bottom bar. Tablets and up: a card. -->
        <section
            class="relative overflow-hidden bg-black text-white max-md:fixed max-md:inset-0 max-md:z-30 md:mx-auto md:my-6 md:aspect-[3/4] md:w-full md:max-w-md md:rounded-3xl"
            aria-label="Scan"
        >
            <video
                v-show="mode === 'face'"
                ref="video"
                class="absolute inset-0 size-full -scale-x-100 object-cover"
                autoplay
                muted
                playsinline
                aria-hidden="true"
            />

            <!-- Title and mode switch -->
            <div
                class="absolute inset-x-0 top-0 z-10 flex flex-col items-center gap-3 bg-linear-to-b from-black/70 to-transparent px-4 pt-[calc(env(safe-area-inset-top)+1rem)] pb-10"
            >
                <h1 class="text-base font-semibold">
                    {{ mode === 'qr' ? 'My QR code' : 'Face check' }}
                </h1>
                <div
                    role="group"
                    aria-label="Mode"
                    class="flex rounded-full bg-white/15 p-1 backdrop-blur"
                >
                    <button
                        v-for="m in modes"
                        :key="m.value"
                        type="button"
                        :aria-pressed="mode === m.value"
                        class="flex min-h-10 items-center gap-2 rounded-full px-4 text-sm font-medium transition focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.97]"
                        :class="
                            mode === m.value
                                ? 'bg-white text-black'
                                : 'text-white/85 hover:bg-white/10'
                        "
                        @click="mode = m.value"
                    >
                        <component
                            :is="m.icon"
                            class="size-4"
                            :variant="mode === m.value ? 'solid' : 'line'"
                            aria-hidden="true"
                        />
                        {{ m.label }}
                    </button>
                </div>
            </div>

            <!-- QR mode: the employee's QR in the frame -->
            <div
                v-if="mode === 'qr'"
                class="absolute inset-0 flex flex-col items-center justify-center gap-5 px-8 text-center"
            >
                <div class="relative">
                    <span
                        v-for="c in corners"
                        :key="c"
                        class="absolute size-10 border-gold"
                        :class="c"
                        aria-hidden="true"
                    />
                    <!-- eslint-disable-next-line vue/no-v-html -- server-made SVG of the employee ID only -->
                    <div
                        v-if="qr"
                        class="rounded-3xl bg-white p-3 [&>svg]:size-56"
                        role="img"
                        :aria-label="`QR code for employee ID ${qr.employee_id}`"
                        v-html="qr.svg"
                    />
                    <div
                        v-else
                        class="flex size-[15.5rem] items-center justify-center rounded-3xl bg-white/10"
                    >
                        <QrCode
                            v-if="qrError"
                            class="size-12 text-white/60"
                            aria-hidden="true"
                        />
                        <Spinner v-else class="size-6 text-white/80" />
                    </div>
                </div>
                <p
                    v-if="qrError"
                    role="alert"
                    class="max-w-xs text-sm text-white/90"
                >
                    {{ qrError }}
                </p>
                <div v-else-if="qr">
                    <p class="font-bold tracking-tight uppercase">
                        {{ qr.name }}
                    </p>
                    <p
                        class="mt-2 inline-block rounded-full bg-white/15 px-4 py-1 text-sm font-bold tracking-wide tabular-nums"
                    >
                        <span class="sr-only">Employee ID </span
                        >{{ qr.employee_id }}
                    </p>
                </div>
                <p v-else class="text-sm text-white/80" aria-live="polite">
                    Loading your QR code…
                </p>
            </div>

            <!-- Face mode: camera problem -->
            <div
                v-else-if="cameraError"
                class="absolute inset-0 flex flex-col items-center justify-center gap-4 px-8 text-center"
                role="alert"
            >
                <CameraOff class="size-10 text-white/70" aria-hidden="true" />
                <p class="max-w-xs text-sm text-white/90">
                    {{ cameraError }}
                </p>
                <Button variant="secondary" @click="startCamera">
                    Try again
                </Button>
            </div>

            <!-- Face mode: oval guide -->
            <div
                v-else
                class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-6"
            >
                <div
                    class="h-80 w-60 rounded-[50%] border-4 shadow-[0_0_0_9999px_rgb(0_0_0/0.55)] transition-colors"
                    :class="
                        checking
                            ? 'border-gold motion-safe:animate-pulse'
                            : 'border-white/80'
                    "
                    aria-hidden="true"
                />
                <p
                    class="max-w-xs px-4 text-center text-sm text-white/90 drop-shadow"
                    aria-live="polite"
                >
                    <template v-if="!cameraReady">Opening the camera…</template>
                    <template v-else-if="checking"
                        >Checking your face…</template
                    >
                    <template v-else
                        >Fit your face in the oval, then tap Capture.</template
                    >
                </p>
            </div>

            <!-- Face mode: capture -->
            <div
                v-if="mode === 'face'"
                class="absolute inset-x-0 bottom-0 z-10 flex flex-col items-center gap-4 bg-linear-to-t from-black/70 to-transparent px-6 pt-12 pb-[calc(env(safe-area-inset-bottom)+6rem)] md:pb-6"
            >
                <p
                    v-if="!props.faceEnabled"
                    class="rounded-full bg-white/15 px-3 py-1 text-center text-xs text-white/90 backdrop-blur"
                >
                    Face recognition is not connected yet.
                </p>
                <button
                    type="button"
                    class="group flex flex-col items-center gap-2 text-sm font-medium focus-visible:outline-none disabled:opacity-60"
                    :disabled="!cameraReady || checking"
                    @click="capture"
                >
                    <span
                        class="flex size-18 items-center justify-center rounded-full bg-white ring-4 ring-white/40 transition group-hover:ring-white/60 group-focus-visible:ring-ring group-active:scale-95"
                    >
                        <Spinner v-if="checking" class="size-6 text-black" />
                        <FaceScan
                            v-else
                            class="size-8 text-black"
                            aria-hidden="true"
                        />
                    </span>
                    {{ checking ? 'Checking…' : 'Capture' }}
                </button>
            </div>
        </section>
    </div>

    <Dialog
        :open="result !== null"
        @update:open="(open: boolean) => !open && (result = null)"
    >
        <DialogContent v-if="result" class="gap-4 sm:max-w-sm">
            <DialogHeader class="text-left">
                <DialogTitle>
                    {{ result.matched ? 'Face matched' : 'No match found' }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        result.matched
                            ? 'The face recognition service found this person.'
                            : 'Try again with your whole face in the oval and good light.'
                    }}
                </DialogDescription>
            </DialogHeader>
            <div
                v-if="result.matched"
                class="rounded-2xl bg-muted/60 px-4 py-3 text-center"
            >
                <p class="text-lg font-bold">{{ result.name ?? '—' }}</p>
                <p
                    v-if="result.employee_id"
                    class="mt-2 inline-block rounded-full bg-brand-soft px-3 py-0.5 text-sm font-bold text-primary tabular-nums"
                >
                    {{ result.employee_id }}
                </p>
                <p
                    v-if="result.confidence !== null"
                    class="mt-2 text-xs text-muted-foreground"
                >
                    {{ Math.round(result.confidence * 100) }}% confidence
                </p>
            </div>
            <DialogFooter class="flex-row justify-end">
                <Button @click="result = null">Try again</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
