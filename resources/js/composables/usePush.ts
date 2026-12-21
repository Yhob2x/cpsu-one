import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { appUrl } from '@/lib/url';

/**
 * Web Push for new HRIS announcements on this browser or phone (through public/sw.js).
 * One shared state, so the first-open prompt and the Updates card always agree.
 */
export type PushState =
    | 'checking'
    | 'hidden'
    | 'install'
    | 'insecure'
    | 'unsupported'
    | 'blocked'
    | 'off'
    | 'on';

const state = ref<PushState>('checking');
const busy = ref(false);
let checked: Promise<void> | null = null;

const isIos = () =>
    /iPad|iPhone|iPod/.test(navigator.userAgent) ||
    (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const installed = () =>
    window.matchMedia('(display-mode: standalone)').matches ||
    (navigator as Navigator & { standalone?: boolean }).standalone === true;

// The worker registers on page load (production builds only); give up after a few seconds instead of hanging.
const worker = () =>
    Promise.race([
        navigator.serviceWorker.ready,
        new Promise<null>((resolve) => setTimeout(() => resolve(null), 5000)),
    ]);

const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
const save = (method: 'POST' | 'DELETE', body: unknown) =>
    fetch(appUrl('/push/subscriptions'), {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': xsrf(),
        },
        body: JSON.stringify(body),
    });

// The VAPID public key arrives base64url-encoded; subscribe() wants the raw bytes.
const keyBytes = (b64: string) =>
    Uint8Array.from(atob(b64.replace(/-/g, '+').replace(/_/g, '/')), (c) =>
        c.charCodeAt(0),
    );

export function usePush() {
    const page = usePage();
    const key = computed(() => page.props.push?.key ?? null);

    const check = () =>
        (checked ??= (async () => {
            if (!key.value) return void (state.value = 'hidden');
            if (!('serviceWorker' in navigator && 'PushManager' in window)) {
                // Say why instead of hiding: plain http (e.g. a LAN address) has no push at all;
                // iPhone and iPad get it only in CPSU ONE added to the Home Screen (iOS 16.4+);
                // in-app browsers (Messenger, Facebook) have none.
                state.value = !window.isSecureContext
                    ? 'insecure'
                    : isIos() && !installed()
                      ? 'install'
                      : 'unsupported';
                return;
            }
            if (Notification.permission === 'denied')
                return void (state.value = 'blocked');
            const reg = await navigator.serviceWorker.getRegistration();
            state.value = (await reg?.pushManager.getSubscription())
                ? 'on'
                : 'off';
        })());

    const turnOn = async () => {
        busy.value = true;
        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                state.value = permission === 'denied' ? 'blocked' : 'off';
                return;
            }
            const reg = await worker();
            if (!reg || !key.value)
                throw new Error('The app is still loading. Reload the page.');
            let sub = await reg.pushManager.getSubscription();
            try {
                sub ??= await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: keyBytes(key.value),
                });
            } catch (e) {
                throw new Error(
                    `This browser refused (${e instanceof Error ? e.name : 'error'}).`,
                );
            }
            const res = await save('POST', sub.toJSON());
            if (res.status === 419)
                throw new Error('Your session expired. Reload the page.');
            if (!res.ok) throw new Error(`Server error ${res.status}.`);
            state.value = 'on';
            toast.success('Notifications are on for this device');
        } catch (e) {
            // Say which step failed, so a report from a phone is enough to fix it.
            toast.error('Notifications could not be turned on.', {
                description: e instanceof Error ? e.message : undefined,
            });
        } finally {
            busy.value = false;
        }
    };

    const turnOff = async () => {
        busy.value = true;
        try {
            const reg = await navigator.serviceWorker.getRegistration();
            const sub = await reg?.pushManager.getSubscription();
            if (sub) {
                await save('DELETE', { endpoint: sub.endpoint });
                await sub.unsubscribe();
            }
            state.value = 'off';
            toast.success('Notifications are off for this device');
        } catch {
            toast.error('Notifications could not be turned off. Try again.');
        } finally {
            busy.value = false;
        }
    };

    return { state, busy, check, turnOn, turnOff };
}
