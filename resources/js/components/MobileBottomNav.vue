<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Link } from '@inertiajs/vue3';
import {
    BellIcon as Bell,
    HouseIcon as House,
    LayoutGridIcon as SquaresFour,
    QrCodeIcon as QrCode,
    UserIcon as User,
} from 'dafyn/vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const { isCurrentOrParentUrl } = useCurrentUrl();

// Favorites are reached from the dashboard and Services; the bar keeps the PWA's five main areas.
const items = [
    { title: 'Home', href: appUrl('/dashboard'), icon: House },
    { title: 'Services', href: appUrl('/systems'), icon: SquaresFour },
    // "Updates", not "Notifications": the page lists announcements. Messages is the floating chat button.
    { title: 'Updates', href: appUrl('/announcements'), icon: Bell },
    {
        title: 'Account',
        href: appUrl('/settings/profile'),
        icon: User,
        active: () => isCurrentOrParentUrl(appUrl('/settings')),
    },
];

const isActive = (item: (typeof items)[number]) =>
    item.active ? item.active() : isCurrentOrParentUrl(item.href);

const itemClass =
    'group flex min-h-16 w-full flex-col items-center justify-end gap-1 pb-2.5 text-2xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset';
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-40 bg-background/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-1px_12px_rgb(0_0_0/0.06)] backdrop-blur md:hidden dark:border-t dark:shadow-none"
        aria-label="Primary"
    >
        <ul class="grid grid-cols-5">
            <template v-for="(item, i) in items" :key="item.href">
                <!-- The raised center button (Scan: My QR in a frame, Face opens the camera) sits between Services and Updates. -->
                <li v-if="i === 2">
                    <Link
                        :href="appUrl('/scan')"
                        :class="[
                            itemClass,
                            isCurrentOrParentUrl(appUrl('/scan'))
                                ? 'font-semibold text-primary'
                                : 'text-muted-foreground',
                        ]"
                        :aria-current="
                            isCurrentOrParentUrl(appUrl('/scan'))
                                ? 'page'
                                : undefined
                        "
                    >
                        <span
                            class="-mt-8 flex size-16 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-md ring-4 shadow-black/10 ring-background transition active:scale-[0.96]"
                        >
                            <QrCode
                                class="size-7"
                                variant="solid"
                                aria-hidden="true"
                            />
                        </span>
                        Scan
                    </Link>
                </li>
                <li>
                    <Link
                        :href="item.href"
                        :class="[
                            itemClass,
                            isActive(item)
                                ? 'font-semibold text-primary'
                                : 'text-muted-foreground',
                        ]"
                        :aria-current="isActive(item) ? 'page' : undefined"
                    >
                        <component
                            :is="item.icon"
                            class="size-6 transition-[scale] duration-150 group-active:scale-90"
                            :variant="isActive(item) ? 'solid' : 'line'"
                            aria-hidden="true"
                        />
                        {{ item.title }}
                    </Link>
                </li>
            </template>
        </ul>
    </nav>
</template>
