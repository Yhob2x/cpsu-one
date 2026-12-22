<script setup lang="ts">
import { computed } from 'vue';

/**
 * The face guide drawn over a camera preview: corner brackets, an oval, a scan sweep while checking,
 * a progress arc (registration steps), a shutter flash when a picture is kept, and a drawn check on success.
 * Purely decorative (aria-hidden): the page says the same thing in text. Static under reduced motion.
 */
const props = withDefaults(
    defineProps<{
        state?: 'idle' | 'scanning' | 'captured' | 'success' | 'error';
        /** 0–1: the solid arc around the oval (registration steps). Null hides it. */
        progress?: number | null;
        /** Darken everything outside the oval. */
        dim?: boolean;
    }>(),
    { state: 'idle', progress: null, dim: true },
);

// One path that starts at the top of the oval, so the progress arc grows clockwise from 12 o'clock.
const OVAL = 'M60 2 A58 78 0 1 1 60 158 A58 78 0 1 1 60 2';

const tone = computed(
    () =>
        ({
            idle: 'text-white/85',
            scanning: 'text-gold',
            captured: 'text-green-400',
            success: 'text-green-400',
            error: 'text-red-400',
        })[props.state],
);

const corners = [
    'top-0 left-0 rounded-tl-2xl border-t-[3px] border-l-[3px]',
    'top-0 right-0 rounded-tr-2xl border-t-[3px] border-r-[3px]',
    'bottom-0 left-0 rounded-bl-2xl border-b-[3px] border-l-[3px]',
    'right-0 bottom-0 rounded-br-2xl border-r-[3px] border-b-[3px]',
];
</script>

<template>
    <div
        class="fsf relative transition-colors duration-300"
        :class="[tone, `is-${state}`]"
        aria-hidden="true"
    >
        <!-- The oval: darkens the outside and tints the inside. -->
        <div
            class="fsf-oval absolute inset-0 rounded-[50%] transition-[background-color,box-shadow] duration-500"
            :class="[
                dim ? 'shadow-[0_0_0_9999px_rgb(0_0_0/0.55)]' : '',
                state === 'success' ? 'bg-green-500/20' : '',
                state === 'error' ? 'bg-red-500/10' : '',
            ]"
        />

        <!-- Inside the oval: the sweep and the flash. clip-path, because Chrome does not clip
             animated layers to a rounded overflow:hidden box. -->
        <div class="absolute inset-0 [clip-path:ellipse(50%_50%_at_50%_50%)]">
            <template v-if="state === 'scanning'">
                <!-- Dot texture, only visible inside the moving band -->
                <div class="fsf-dots absolute inset-0" />
                <!-- The band: a soft tint trailing a bright line -->
                <div
                    class="fsf-band absolute inset-x-0 top-0 h-2/5 bg-linear-to-b from-transparent to-current/30"
                >
                    <span
                        class="absolute inset-x-[6%] bottom-0 h-0.5 rounded-full bg-current shadow-[0_0_12px_2px_currentColor]"
                    />
                </div>
            </template>

            <!-- Shutter flash when a picture is kept -->
            <div
                v-if="state === 'captured'"
                class="fsf-flash absolute inset-0 bg-white"
            />
        </div>

        <!-- Corner brackets, a little outside the oval (above its dimming); they close in on success. -->
        <div class="fsf-brackets absolute -inset-5">
            <span
                v-for="c in corners"
                :key="c"
                class="absolute size-7 border-current opacity-90"
                :class="c"
            />
        </div>

        <!-- Stretched to the box, so the oval always sits on the cutout's edge -->
        <svg
            class="absolute inset-0 size-full overflow-visible"
            viewBox="0 0 120 160"
            preserveAspectRatio="none"
            fill="none"
        >
            <!-- Guide: dashed while waiting or scanning, solid once done -->
            <path
                :d="OVAL"
                class="fsf-dash"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                vector-effect="non-scaling-stroke"
                :stroke-dasharray="
                    state === 'success' || state === 'captured'
                        ? undefined
                        : '4 7'
                "
                :opacity="progress !== null ? 0.45 : 1"
            />
            <!-- Progress arc (no non-scaling-stroke here or on the check: Chrome then ignores pathLength) -->
            <path
                v-if="progress !== null"
                :d="OVAL"
                pathLength="100"
                class="transition-[stroke-dasharray] duration-500 ease-out"
                stroke="currentColor"
                stroke-width="3"
                stroke-linecap="round"
                :stroke-opacity="progress > 0 ? 1 : 0"
                :stroke-dasharray="`${Math.max(0, Math.min(1, progress)) * 100} 100`"
            />
            <!-- Success: a check drawn in the middle -->
            <path
                v-if="state === 'success'"
                class="fsf-check"
                d="M42 82 l12 12 l26 -28"
                pathLength="1"
                stroke="currentColor"
                stroke-width="4"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>

        <!-- Success: a ring that ripples out once -->
        <span
            v-if="state === 'success'"
            class="fsf-ripple absolute inset-0 rounded-[50%] border-2 border-current"
        />
    </div>
</template>

<style scoped>
.fsf-brackets {
    transition: inset 400ms cubic-bezier(0.22, 1, 0.36, 1);
}
.is-success .fsf-brackets {
    inset: -0.5rem;
}

.fsf-dots {
    background-image: radial-gradient(
        circle,
        currentColor 1px,
        transparent 1.5px
    );
    background-size: 10px 10px;
    opacity: 0.55;
    mask-image: linear-gradient(to bottom, transparent, #000 85%, transparent);
    mask-size: 100% 40%;
    mask-repeat: no-repeat;
}

@media (prefers-reduced-motion: no-preference) {
    .is-idle .fsf-dash,
    .is-scanning .fsf-dash {
        animation: fsf-march 1.6s linear infinite;
    }
    .is-idle .fsf-oval {
        animation: fsf-breathe 2.4s ease-in-out infinite;
    }
    .is-scanning .fsf-brackets {
        animation: fsf-focus 1.8s ease-in-out infinite;
    }
    .fsf-band {
        animation: fsf-sweep 1.8s cubic-bezier(0.45, 0, 0.55, 1) infinite;
    }
    .fsf-dots {
        animation: fsf-sweep-mask 1.8s cubic-bezier(0.45, 0, 0.55, 1) infinite;
    }
    .fsf-flash {
        animation: fsf-flash 450ms ease-out forwards;
    }
    .fsf-check {
        stroke-dasharray: 1;
        stroke-dashoffset: 1;
        animation: fsf-draw 450ms 150ms cubic-bezier(0.65, 0, 0.35, 1) forwards;
    }
    .fsf-ripple {
        animation: fsf-ripple 900ms ease-out forwards;
    }
    .is-error {
        animation: fsf-shake 400ms ease-in-out;
    }
}

/* Reduced motion: the same states, without movement. */
@media (prefers-reduced-motion: reduce) {
    .fsf-band,
    .fsf-flash,
    .fsf-ripple {
        display: none;
    }
    .fsf-dots {
        mask-image: none;
        opacity: 0.2;
    }
}

@keyframes fsf-march {
    to {
        stroke-dashoffset: -22;
    }
}
@keyframes fsf-breathe {
    50% {
        scale: 1.025;
    }
}
@keyframes fsf-focus {
    50% {
        inset: -0.875rem;
    }
}
/* The band (40% tall) travels from just above the oval to just below it. */
@keyframes fsf-sweep {
    0% {
        translate: 0 -100%;
        opacity: 0;
    }
    12%,
    88% {
        opacity: 1;
    }
    100% {
        translate: 0 250%;
        opacity: 0;
    }
}
/* Same path for the dot mask, so the dots light up only where the band is. */
@keyframes fsf-sweep-mask {
    0% {
        mask-position: 0 -67%;
    }
    100% {
        mask-position: 0 167%;
    }
}
@keyframes fsf-flash {
    from {
        opacity: 0.7;
    }
    to {
        opacity: 0;
    }
}
@keyframes fsf-draw {
    to {
        stroke-dashoffset: 0;
    }
}
@keyframes fsf-ripple {
    from {
        opacity: 0.8;
        scale: 1;
    }
    to {
        opacity: 0;
        scale: 1.25;
    }
}
@keyframes fsf-shake {
    20%,
    60% {
        translate: -6px 0;
    }
    40%,
    80% {
        translate: 6px 0;
    }
}
</style>
