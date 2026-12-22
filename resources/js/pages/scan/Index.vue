<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, router } from '@inertiajs/vue3';
import {
    CameraIcon as Camera,
    CameraOffIcon as CameraOff,
    CheckCircleIcon as CheckCircle,
    ChevronLeftIcon as ChevronLeft,
    ChevronRightIcon as ChevronRight,
    CloseCircleIcon as CloseCircle,
    FaceScanIcon as FaceScan,
    QrCodeIcon as QrCode,
    ShieldCheckIcon as ShieldCheck,
    TrashIcon as Trash,
} from 'dafyn/vue';
import {
    computed,
    onBeforeUnmount,
    onMounted,
    ref,
    useTemplateRef,
    watch,
} from 'vue';
import { toast } from 'vue-sonner';
import FaceScanFrame from '@/components/FaceScanFrame.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
        breadcrumbs: [{ title: 'Scan', href: appUrl('/scan') }],
        hideMobileHeader: true,
    },
});

const props = defineProps<{
    face: {
        enabled: boolean;
        hasEmployeeId: boolean;
        registered: boolean;
        photoFallback: boolean;
    };
}>();

type Mode = 'qr' | 'face';
type VerifyResult = {
    matched: boolean;
    score: number | null;
    threshold: number | null;
    reason: string | null;
};

const modes = [
    { value: 'qr' as const, label: 'My QR', icon: QrCode },
    { value: 'face' as const, label: 'Face', icon: FaceScan },
];

// QR mode shows the employee's own QR in the frame (no camera); only Face mode opens the camera.
const mode = ref<Mode>('qr');
const video = useTemplateRef<HTMLVideoElement>('video');

// --- Face state: register (consent → 3 pictures) or verify; FaceID is only called by our server (/face/*). ---
const registered = ref(props.face.registered);
const agreed = ref(false);
const enrolling = ref(false); // consent given, taking pictures
const shots = ref<Blob[]>([]);
const POSES = [
    {
        pose: 'front',
        label: 'Look straight',
        hint: 'Look straight at the camera.',
    },
    {
        pose: 'left',
        label: 'Turn left',
        hint: 'Turn your head slightly to your left.',
    },
    {
        pose: 'right',
        label: 'Turn right',
        hint: 'Turn your head slightly to your right.',
    },
] as const;
const busy = ref(false);
const hint = ref<string | null>(null); // guidance after a failed picture
const result = ref<VerifyResult | null>(null);
const confirmRemove = ref(false);

const saving = ref(false); // the 3 pictures are being sent for registration
const justRegistered = ref(false); // success screen (camera off) right after registering

const stage = computed(() => {
    if (!props.face.enabled) return 'off';
    if (!props.face.hasEmployeeId) return 'no-id';
    if (justRegistered.value) return 'done';
    if (enrolling.value) return 'enrol';
    return registered.value ? 'verify' : 'consent';
});
const usesCamera = computed(
    () => mode.value === 'face' && ['enrol', 'verify'].includes(stage.value),
);
const step = computed(() => POSES[shots.value.length] ?? POSES[0]);

// --- Front camera, only while taking pictures. ---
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
        const name = (e as DOMException).name;
        cameraError.value =
            name === 'NotAllowedError'
                ? 'Camera access is blocked. Allow the camera for this site in your browser settings, then try again.'
                : name === 'NotFoundError'
                  ? 'No camera was found on this device. Use a phone or a computer with a camera.'
                  : 'The camera could not be opened. Close other apps using it, then try again.';
    }
};

watch(usesCamera, (on) => (on ? startCamera() : stopCamera()));
onBeforeUnmount(stopCamera);
watch(mode, (m) => {
    hint.value = null;
    if (m === 'qr') loadQr();
});
onMounted(loadQr);

// --- My QR: same data as the QR card (/my/qr: employee ID only), loaded once. ---
type Qr = { employee_id: string; name: string; svg: string };
const qr = ref<Qr | null>(null);
const qrError = ref<string | null>(null);

async function loadQr() {
    if (qr.value) return;
    qrError.value = null;
    try {
        const res = await fetch(appUrl('/my/qr'), {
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
}

// --- Pictures and server calls ---
const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

/** A JPEG, longest side at most 960 px (FaceID: max 2 MB, 6 MP). */
const toJpeg = async (
    source: CanvasImageSource,
    w: number,
    h: number,
): Promise<Blob> => {
    const scale = Math.min(1, 960 / Math.max(w, h));
    const c = document.createElement('canvas');
    c.width = Math.round(w * scale);
    c.height = Math.round(h * scale);
    c.getContext('2d')!.drawImage(source, 0, 0, c.width, c.height);
    const blob = await new Promise<Blob | null>((r) =>
        c.toBlob(r, 'image/jpeg', 0.85),
    );
    if (!blob) throw new Error('capture failed');
    return blob;
};

// Local testing only (face.photoFallback): a computer without a camera picks a photo instead.
const photoMode = ref(false);
const photoInput = useTemplateRef<HTMLInputElement>('photo');
let pickDone: ((file: File | null) => void) | null = null;
const pickPhoto = () =>
    new Promise<File | null>((resolve) => {
        pickDone = resolve;
        photoInput.value!.click();
    });
const onPhoto = (e: Event) => {
    const input = e.target as HTMLInputElement;
    pickDone?.(input.files?.[0] ?? null);
    pickDone = null;
    input.value = '';
};
const usePhotos = () => {
    photoMode.value = true;
    cameraError.value = null;
};

/** The next picture: the live frame, or a picked photo in photo mode (null = nothing picked). */
const capture = async (): Promise<Blob | null> => {
    if (!photoMode.value) {
        const v = video.value!;
        return toJpeg(v, v.videoWidth, v.videoHeight);
    }
    const file = await pickPhoto();
    if (!file) return null;
    const image = await createImageBitmap(file);
    try {
        return await toJpeg(image, image.width, image.height);
    } finally {
        image.close();
    }
};

const canShoot = computed(
    () => (cameraReady.value || photoMode.value) && !busy.value,
);

/** Sends to our /face/* routes; failures become a guidance message (retake) or a toast. */
let lastFailureWasRetake = false;
const call = async (method: string, url: string, body?: FormData) => {
    lastFailureWasRetake = false;
    try {
        const res = await fetch(url, {
            method,
            body,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok) return data;
        const message =
            data.message ?? 'Face recognition did not answer. Try again.';
        if (data.retake || res.status === 422) {
            lastFailureWasRetake = true;
            hint.value = message;
        } else toast.error(message);
    } catch {
        toast.error('Face recognition did not answer. Check your connection.');
    }
    return null;
};

const startEnrol = () => {
    shots.value = [];
    hint.value = null;
    autoPaused.value = false;
    enrolling.value = true;
};

const cancelEnrol = () => {
    enrolling.value = false;
    agreed.value = false;
    shots.value = [];
    hint.value = null;
};

type ShotOutcome = 'kept' | 'retry' | 'failed' | 'done' | 'skipped';

/**
 * Enrolment: quality-check one picture; a good one is kept, and after 3 good ones they are registered.
 * Used by the automatic capture below, and by the button in photo mode (local testing).
 */
const takeEnrolShot = async (): Promise<ShotOutcome> => {
    if (!canShoot.value) return 'skipped';
    try {
        const shot = await capture();
        if (!shot) return 'skipped';
        busy.value = true;
        const check = new FormData();
        check.append('image', shot, 'face.jpg');
        check.append('pose', step.value.pose);
        // The last hint stays until this answer replaces it, so the guidance does not blink every second.
        const quality = await call(
            'POST',
            appUrl('/face/quality-check'),
            check,
        );
        // A retake message (no face, blurry…) is shown as the hint and capture goes on; anything else stops it.
        if (!quality) return lastFailureWasRetake ? 'retry' : 'failed';
        if (!quality.ok) {
            hint.value = quality.message;
            return 'retry';
        }
        hint.value = null;
        shots.value.push(shot);
        if (shots.value.length < POSES.length) return 'kept';

        const body = new FormData();
        body.append('consent', '1');
        shots.value.forEach((s, i) => {
            body.append('images[]', s, `face${i + 1}.jpg`);
            body.append('poses[]', POSES[i].pose);
        });
        saving.value = true;
        const done = await call('POST', appUrl('/face/enroll'), body).finally(
            () => (saving.value = false),
        );
        if (done) {
            registered.value = true;
            enrolling.value = false;
            agreed.value = false;
            justRegistered.value = true; // success screen; the camera turns off
            toast.success('Your face is registered.');
            return 'done';
        }
        shots.value = []; // start the pictures again
        return 'failed';
    } catch {
        toast.error('The picture could not be taken. Try again.');
        return 'failed';
    } finally {
        busy.value = false;
    }
};

// --- Automatic capture: about one check a second; a good picture is kept without a tap. ---
const AUTO_INTERVAL_MS = 1000;
const STEP_GIVE_UP_MS = 20_000; // per step: then pause with a Continue button instead of checking forever
const KEPT_PAUSE_MS = 1300; // time to read "Got it" and the next instruction
const autoPaused = ref(false);
const justKept = ref(false);
let autoRun = 0;

const sleep = (ms: number) => new Promise((r) => setTimeout(r, ms));
const canAuto = () =>
    stage.value === 'enrol' && cameraReady.value && !photoMode.value;

const autoEnrol = async () => {
    const mine = ++autoRun;
    autoPaused.value = false;
    let giveUpAt = Date.now() + STEP_GIVE_UP_MS;

    while (mine === autoRun && canAuto()) {
        if (Date.now() > giveUpAt) {
            autoPaused.value = true;
            return;
        }
        const started = Date.now();
        const outcome = await takeEnrolShot();
        if (mine !== autoRun) return;
        if (outcome === 'done') return;
        if (outcome === 'failed') {
            autoPaused.value = true;
            return;
        }
        if (outcome === 'kept') {
            justKept.value = true;
            await sleep(KEPT_PAUSE_MS);
            justKept.value = false;
            giveUpAt = Date.now() + STEP_GIVE_UP_MS; // each step gets its own time
            continue;
        }
        await sleep(Math.max(0, AUTO_INTERVAL_MS - (Date.now() - started)));
    }
};

const stopAuto = () => {
    autoRun++;
    justKept.value = false;
};

watch(
    () => canAuto(),
    (on) => (on ? autoEnrol() : stopAuto()),
);
onBeforeUnmount(stopAuto);

/** One frame, one decision (FaceID: a non-match is a normal answer). */
const verify = async () => {
    if (!canShoot.value) return;
    hint.value = null;
    try {
        const shot = await capture();
        if (!shot) return;
        busy.value = true;
        const body = new FormData();
        body.append('image', shot, 'face.jpg');
        const data = await call('POST', appUrl('/face/verify'), body);
        if (data) result.value = data;
    } catch {
        toast.error('The picture could not be taken. Try again.');
    } finally {
        busy.value = false;
    }
};

const remove = async () => {
    busy.value = true;
    const done = await call('DELETE', appUrl('/face'));
    busy.value = false;
    confirmRemove.value = false;
    if (done) {
        registered.value = false;
        toast.success('Your face data was removed.');
    }
};

// --- What the oval shows, and the one line of guidance under it. ---
const frameState = computed(() => {
    if (result.value) return result.value.matched ? 'success' : 'error';
    if (justKept.value) return 'captured';
    if (!cameraReady.value && !photoMode.value) return 'idle';
    if (saving.value || busy.value) return 'scanning';
    if (stage.value === 'enrol' && !photoMode.value && !autoPaused.value)
        return 'scanning';
    return 'idle';
});

const progress = computed(() =>
    stage.value === 'enrol' ? shots.value.length / POSES.length : null,
);

// Which way to turn, drawn beside the oval (the preview is mirrored, so the user's left is the screen's left).
const turn = computed(() =>
    stage.value === 'enrol' &&
    !justKept.value &&
    !saving.value &&
    !autoPaused.value &&
    cameraReady.value
        ? step.value.pose
        : null,
);

const guidance = computed(() => {
    if (!cameraReady.value && !photoMode.value) return 'Opening the camera…';
    if (justKept.value)
        return shots.value.length < POSES.length
            ? `Got it ✓ Next: ${step.value.hint}`
            : 'Got it ✓ Saving your face…';
    if (saving.value) return 'Saving your face… Keep this page open.';
    // The real reason first (e.g. face already registered to another account), then the generic pause.
    if (hint.value) return hint.value;
    if (stage.value === 'enrol' && autoPaused.value)
        return `Step ${shots.value.length + 1}: we could not get a clear picture. Fit your face in the oval in good light, then tap Continue.`;
    if (stage.value === 'enrol') return step.value.hint;
    if (busy.value) return 'Checking…';
    return 'Fit your face in the oval, then tap Verify.';
});

const corners = [
    '-top-1 -left-1 rounded-tl-3xl border-t-4 border-l-4',
    '-top-1 -right-1 rounded-tr-3xl border-t-4 border-r-4',
    '-bottom-1 -left-1 rounded-bl-3xl border-b-4 border-l-4',
    '-right-1 -bottom-1 rounded-br-3xl border-r-4 border-b-4',
];

const linkButton =
    'min-h-10 rounded-full px-3 text-sm text-white/85 underline-offset-4 hover:text-white hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';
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
                v-show="usesCamera"
                ref="video"
                class="absolute inset-0 size-full -scale-x-100 object-cover"
                autoplay
                muted
                playsinline
                aria-hidden="true"
            />
            <!-- Without the camera: a soft brand glow instead of flat black -->
            <Transition
                enter-active-class="transition-opacity duration-500"
                enter-from-class="opacity-0"
                leave-active-class="transition-opacity duration-300"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="!usesCamera"
                    class="pointer-events-none absolute inset-0 bg-radial-[at_50%_40%] from-primary/55 via-primary/15 to-black"
                    aria-hidden="true"
                />
            </Transition>

            <!-- Title and mode switch -->
            <div
                class="absolute inset-x-0 top-0 z-10 flex flex-col items-center gap-3 bg-linear-to-b from-black/70 to-transparent px-4 pt-[calc(env(safe-area-inset-top)+1rem)] pb-10"
            >
                <h1 class="text-base font-semibold">
                    {{
                        mode === 'qr'
                            ? 'My QR code'
                            : stage === 'done'
                              ? 'All set'
                              : stage === 'verify'
                                ? 'Face check'
                                : 'Register your face'
                    }}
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

            <!-- Face: not available -->
            <div
                v-else-if="stage === 'off' || stage === 'no-id'"
                class="absolute inset-0 flex flex-col items-center justify-center gap-4 px-8 text-center"
            >
                <FaceScan class="size-12 text-white/60" aria-hidden="true" />
                <p class="max-w-xs text-sm text-white/90">
                    {{
                        stage === 'off'
                            ? 'Face recognition is not connected yet. Ask the CPSU ONE administrators.'
                            : 'Your account is not linked to an HRIS record yet, so it has no employee ID for face registration.'
                    }}
                </p>
            </div>

            <!-- Face: consent before anything is captured -->
            <div
                v-else-if="stage === 'consent'"
                class="absolute inset-x-4 top-1/2 z-10 mx-auto max-h-[calc(100%-10rem)] max-w-sm -translate-y-1/2 animate-in overflow-y-auto rounded-3xl bg-background p-5 text-foreground shadow-2xl duration-300 fade-in slide-in-from-bottom-4 max-md:top-[calc(50%+1.5rem)]"
            >
                <!-- Animated badge: the same scan sweep the camera uses -->
                <div class="flex justify-center pt-1 pb-4" aria-hidden="true">
                    <span
                        class="relative grid size-20 place-items-center rounded-full bg-brand-soft text-primary"
                    >
                        <span
                            class="badge-ripple absolute inset-0 rounded-full bg-primary/15"
                        />
                        <FaceScan class="size-10" />
                        <span
                            class="scan-badge-line absolute inset-x-5 top-5 h-0.5 rounded-full bg-primary/70"
                        />
                    </span>
                </div>
                <h2 class="text-center text-lg font-semibold">
                    Register your face
                </h2>
                <p class="mt-1 text-center text-sm text-muted-foreground">
                    Sign in and confirm it is you, just by looking at the
                    camera.
                </p>
                <ul class="mt-4 grid gap-3 text-sm">
                    <li class="flex gap-3">
                        <span
                            class="grid size-8 shrink-0 place-items-center rounded-full bg-muted text-primary"
                            aria-hidden="true"
                        >
                            <Camera class="size-4" />
                        </span>
                        <span class="text-muted-foreground">
                            <span class="font-medium text-foreground"
                                >3 pictures, taken automatically.</span
                            >
                            They go to the university's face recognition
                            service, linked to your employee ID only.
                        </span>
                    </li>
                    <li class="flex gap-3">
                        <span
                            class="grid size-8 shrink-0 place-items-center rounded-full bg-muted text-primary"
                            aria-hidden="true"
                        >
                            <ShieldCheck class="size-4" />
                        </span>
                        <span class="text-muted-foreground">
                            <span class="font-medium text-foreground"
                                >Only a face template is kept.</span
                            >
                            CPSU ONE does not keep the pictures.
                        </span>
                    </li>
                    <li class="flex gap-3">
                        <span
                            class="grid size-8 shrink-0 place-items-center rounded-full bg-muted text-primary"
                            aria-hidden="true"
                        >
                            <Trash class="size-4" />
                        </span>
                        <span class="text-muted-foreground">
                            <span class="font-medium text-foreground"
                                >Remove it any time,</span
                            >
                            right here.
                        </span>
                    </li>
                </ul>
                <label
                    class="mt-5 flex cursor-pointer items-start gap-3 rounded-xl bg-muted/60 p-3 text-sm transition hover:bg-muted"
                >
                    <Checkbox v-model="agreed" class="mt-0.5" />
                    I agree to register my face for identity checks in CPSU ONE.
                </label>
                <Button
                    class="mt-4 h-11 w-full transition-all"
                    :disabled="!agreed"
                    @click="startEnrol"
                >
                    <FaceScan class="size-5" aria-hidden="true" />
                    Start
                </Button>
            </div>

            <!-- Face: registered just now (camera off) -->
            <div
                v-else-if="stage === 'done'"
                class="absolute inset-x-4 top-1/2 z-10 mx-auto max-w-sm -translate-y-1/2 animate-in rounded-3xl bg-background p-6 text-center text-foreground shadow-2xl duration-300 zoom-in-95 fade-in"
                role="status"
            >
                <!-- Check drawn inside a circle that fills, then one ripple -->
                <span
                    class="relative mx-auto grid size-18 place-items-center"
                    aria-hidden="true"
                >
                    <span
                        class="done-ripple absolute inset-0 rounded-full bg-primary/25"
                    />
                    <span
                        class="done-pop relative grid size-18 place-items-center rounded-full bg-primary text-primary-foreground shadow-lg shadow-primary/30"
                    >
                        <svg viewBox="0 0 24 24" class="size-9" fill="none">
                            <path
                                class="done-check"
                                d="M6 12.5l4 4 8-9"
                                pathLength="1"
                                stroke="currentColor"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </span>
                </span>
                <h2 class="mt-4 text-lg font-semibold">Face registered</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    You can now sign in with your face: tap "Sign in with your
                    face" on the sign-in page. You can see this any time in
                    Account.
                </p>
                <div class="mt-5 grid gap-2">
                    <Button @click="router.visit(appUrl('/dashboard'))">
                        Done
                    </Button>
                    <Button variant="ghost" @click="justRegistered = false">
                        Check my face
                    </Button>
                </div>
            </div>

            <!-- Face: camera problem -->
            <div
                v-else-if="cameraError && !photoMode"
                class="absolute inset-0 flex flex-col items-center justify-center gap-4 px-8 text-center"
                role="alert"
            >
                <CameraOff class="size-10 text-white/70" aria-hidden="true" />
                <p class="max-w-xs text-sm text-white/90">
                    {{ cameraError }}
                </p>
                <div class="flex flex-wrap justify-center gap-2">
                    <Button variant="secondary" @click="startCamera">
                        Try again
                    </Button>
                    <Button
                        v-if="props.face.photoFallback"
                        variant="outline"
                        class="border-white/40 bg-transparent text-white hover:bg-white/10 hover:text-white"
                        @click="usePhotos"
                    >
                        Use a photo instead
                    </Button>
                </div>
                <p
                    v-if="props.face.photoFallback"
                    class="text-xs text-white/60"
                >
                    Photo upload is for local testing only.
                </p>
            </div>

            <!-- Face: oval guide and guidance -->
            <div
                v-else
                class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-5 pt-24 pb-[calc(env(safe-area-inset-bottom)+14rem)] md:pt-32 md:pb-44"
            >
                <div class="relative">
                    <FaceScanFrame
                        :state="frameState"
                        :progress="progress"
                        class="aspect-[7/9] h-[min(18rem,36svh)] md:h-48"
                    />
                    <!-- Which way to turn: a nudging arrow beside the oval -->
                    <Transition
                        enter-active-class="transition duration-300 ease-out"
                        enter-from-class="opacity-0"
                        leave-active-class="transition duration-150 ease-in"
                        leave-to-class="opacity-0"
                    >
                        <span
                            v-if="turn === 'left' || turn === 'right'"
                            :key="turn"
                            class="absolute top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-gold text-gold-foreground shadow-lg"
                            :class="
                                turn === 'left'
                                    ? 'turn-left -left-16'
                                    : 'turn-right -right-16'
                            "
                            aria-hidden="true"
                        >
                            <component
                                :is="
                                    turn === 'left' ? ChevronLeft : ChevronRight
                                "
                                class="size-6"
                            />
                        </span>
                    </Transition>
                </div>
                <div
                    class="grid min-h-14 place-items-start px-4"
                    aria-live="polite"
                >
                    <Transition
                        mode="out-in"
                        enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
                        enter-from-class="translate-y-1.5 opacity-0"
                        leave-active-class="transition duration-100 ease-in motion-reduce:transition-none"
                        leave-to-class="-translate-y-1 opacity-0"
                    >
                        <p
                            :key="guidance"
                            class="max-w-xs rounded-2xl px-4 py-2 text-center text-sm font-medium backdrop-blur-sm"
                            :class="
                                hint
                                    ? 'bg-black/70 text-white'
                                    : justKept
                                      ? 'bg-green-600/85 text-white'
                                      : 'bg-black/35 text-white/95'
                            "
                        >
                            {{ guidance }}
                        </p>
                    </Transition>
                </div>
            </div>

            <!-- Face: actions -->
            <div
                v-if="
                    mode === 'face' && usesCamera && (!cameraError || photoMode)
                "
                class="absolute inset-x-0 bottom-0 z-10 flex flex-col items-center gap-3 bg-linear-to-t from-black/70 to-transparent px-6 pt-12 pb-[calc(env(safe-area-inset-bottom)+6rem)] md:pb-6"
            >
                <!-- Steps: done ones ticked, the current one highlighted -->
                <ol
                    v-if="stage === 'enrol'"
                    class="flex flex-wrap justify-center gap-2"
                    :aria-label="`Step ${Math.min(shots.length + 1, POSES.length)} of ${POSES.length}`"
                >
                    <li
                        v-for="(p, i) in POSES"
                        :key="p.pose"
                        class="flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition-all duration-300"
                        :class="
                            i < shots.length
                                ? 'bg-green-500/90 text-white'
                                : i === shots.length
                                  ? 'bg-white text-black shadow-[0_0_0_4px_rgb(255_255_255/0.18)]'
                                  : 'bg-white/15 text-white/70'
                        "
                        :aria-current="i === shots.length ? 'step' : undefined"
                    >
                        <CheckCircle
                            v-if="i < shots.length"
                            class="step-pop size-3.5"
                            variant="solid"
                            aria-hidden="true"
                        />
                        <span v-else aria-hidden="true">{{ i + 1 }}</span>
                        {{ p.label }}
                    </li>
                </ol>

                <!-- Registering: pictures are taken automatically; the button only shows to continue after a pause. -->
                <p
                    v-if="stage === 'enrol' && !photoMode && !autoPaused"
                    class="text-sm text-white/80"
                >
                    Hold still. Pictures are taken automatically.
                </p>

                <button
                    v-else
                    type="button"
                    class="group flex flex-col items-center gap-2 text-sm font-medium focus-visible:outline-none disabled:opacity-60"
                    :disabled="!canShoot"
                    @click="
                        stage !== 'enrol'
                            ? verify()
                            : photoMode
                              ? takeEnrolShot()
                              : autoEnrol()
                    "
                >
                    <span
                        class="flex size-18 items-center justify-center rounded-full bg-white ring-4 ring-white/40 transition group-hover:ring-white/60 group-focus-visible:ring-ring group-active:scale-95"
                    >
                        <Spinner v-if="busy" class="size-6 text-black" />
                        <FaceScan
                            v-else
                            class="size-8 text-black"
                            aria-hidden="true"
                        />
                    </span>
                    {{
                        busy
                            ? 'Checking…'
                            : stage === 'enrol'
                              ? photoMode
                                  ? `Choose photo ${shots.length + 1} of ${POSES.length}`
                                  : 'Continue'
                              : photoMode
                                ? 'Choose photo to verify'
                                : 'Verify'
                    }}
                </button>
                <input
                    v-if="props.face.photoFallback"
                    ref="photo"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    @change="onPhoto"
                    @cancel="onPhoto"
                />

                <div class="flex gap-1">
                    <template v-if="stage === 'enrol'">
                        <button
                            type="button"
                            :class="linkButton"
                            @click="cancelEnrol"
                        >
                            Cancel
                        </button>
                    </template>
                    <template v-else>
                        <button
                            type="button"
                            :class="linkButton"
                            @click="registered = false"
                        >
                            Register again
                        </button>
                        <button
                            type="button"
                            :class="linkButton"
                            aria-haspopup="dialog"
                            @click="confirmRemove = true"
                        >
                            Remove my face data
                        </button>
                    </template>
                </div>
            </div>
        </section>
    </div>

    <!-- Verification result -->
    <Dialog
        :open="result !== null"
        @update:open="(open: boolean) => !open && (result = null)"
    >
        <DialogContent v-if="result" class="gap-4 sm:max-w-sm">
            <span
                class="done-pop grid size-14 place-items-center rounded-full"
                :class="
                    result.matched
                        ? 'bg-brand-soft text-primary'
                        : 'bg-destructive/10 text-destructive'
                "
                aria-hidden="true"
            >
                <svg
                    v-if="result.matched"
                    viewBox="0 0 24 24"
                    class="size-8"
                    fill="none"
                >
                    <path
                        class="done-check"
                        d="M6 12.5l4 4 8-9"
                        pathLength="1"
                        stroke="currentColor"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
                <CloseCircle v-else class="size-8" />
            </span>
            <DialogHeader class="text-left">
                <DialogTitle>
                    {{ result.matched ? 'It’s you' : 'No match' }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        result.matched
                            ? 'Your face matches your registered face.'
                            : 'Your face did not match. Try again with your whole face in the oval and even light.'
                    }}
                </DialogDescription>
            </DialogHeader>
            <p
                v-if="result.score !== null"
                class="rounded-xl bg-muted/60 px-3 py-2 text-center text-sm text-muted-foreground tabular-nums"
            >
                Similarity {{ Math.round(result.score * 100) }}% (needs
                {{ Math.round((result.threshold ?? 0) * 100) }}%)
            </p>
            <DialogFooter class="flex-row justify-end">
                <Button @click="result = null">Done</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Remove face data -->
    <Dialog v-model:open="confirmRemove">
        <DialogContent class="gap-4 sm:max-w-sm">
            <DialogHeader class="text-left">
                <DialogTitle>Remove your face data?</DialogTitle>
                <DialogDescription>
                    Your face template is deleted from the face recognition
                    service and your consent is withdrawn. You can register
                    again later.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="flex-row justify-end gap-2">
                <Button variant="outline" @click="confirmRemove = false">
                    Cancel
                </Button>
                <Button variant="destructive" :disabled="busy" @click="remove">
                    <Spinner v-if="busy" class="size-4" />
                    Remove
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    /* Consent badge: a line sweeping over the face icon */
    .scan-badge-line {
        animation: scan-badge 2s ease-in-out infinite;
    }
    .badge-ripple {
        animation: badge-ripple 2.4s ease-out infinite;
    }
    /* Success: the circle pops, the check draws itself, one ripple */
    .done-pop {
        animation: done-pop 450ms cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
    }
    .done-check {
        stroke-dasharray: 1;
        stroke-dashoffset: 1;
        animation: draw 400ms 250ms cubic-bezier(0.65, 0, 0.35, 1) forwards;
    }
    .done-ripple {
        animation: ripple 1.1s 300ms ease-out backwards;
        opacity: 0;
    }
    .step-pop {
        animation: done-pop 350ms cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    /* Turn hint: nudges toward the side to turn */
    .turn-left {
        animation: nudge-left 1.1s ease-in-out infinite;
    }
    .turn-right {
        animation: nudge-right 1.1s ease-in-out infinite;
    }
}

@keyframes scan-badge {
    0%,
    100% {
        translate: 0 0;
        opacity: 0;
    }
    15%,
    85% {
        opacity: 1;
    }
    50% {
        translate: 0 2.25rem;
    }
}
@keyframes badge-ripple {
    from {
        scale: 1;
        opacity: 1;
    }
    70%,
    to {
        scale: 1.3;
        opacity: 0;
    }
}
@keyframes done-pop {
    from {
        scale: 0.4;
        opacity: 0;
    }
}
@keyframes draw {
    to {
        stroke-dashoffset: 0;
    }
}
@keyframes ripple {
    from {
        scale: 1;
        opacity: 0.9;
    }
    to {
        scale: 1.8;
        opacity: 0;
    }
}
@keyframes nudge-left {
    50% {
        translate: -6px -50%;
    }
}
@keyframes nudge-right {
    50% {
        translate: 6px -50%;
    }
}
</style>
