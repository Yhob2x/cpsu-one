<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BellIcon as Bell,
    HouseIcon as House,
    LayoutGridIcon as SquaresFour,
    StarIcon as Star,
    UserIcon as User,
} from 'dafyn/vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const page = usePage();
const { isCurrentOrParentUrl } = useCurrentUrl();

// Services and Favorites share /systems; the favorites query tells them apart.
const onFavorites = () => page.url.includes('favorites=1');

// The middle item is the raised center button.
const items = [
    { title: 'Home', href: '/dashboard', icon: House },
    {
        title: 'Favorites',
        href: '/systems?favorites=1',
        icon: Star,
        active: () => isCurrentOrParentUrl('/systems') && onFavorites(),
    },
    {
        title: 'Services',
        href: '/systems',
        icon: SquaresFour,
        active: () => isCurrentOrParentUrl('/systems') && !onFavorites(),
    },
    // "Updates", not "Notifications": the page lists announcements; in-app notifications do not exist yet (docs/17 L8).
    { title: 'Updates', href: '/announcements', icon: Bell },
    {
        title: 'Account',
        href: '/settings/profile',
        icon: User,
        active: () => isCurrentOrParentUrl('/settings'),
    },
];

const isActive = (item: (typeof items)[number]) =>
    item.active ? item.active() : isCurrentOrParentUrl(item.href);
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-40 bg-background/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-1px_12px_rgb(0_0_0/0.06)] backdrop-blur md:hidden dark:border-t dark:shadow-none"
        aria-label="Primary"
    >
        <ul class="grid grid-cols-5">
            <li v-for="(item, i) in items" :key="item.href">
                <Link
                    :href="item.href"
                    class="group flex min-h-16 flex-col items-center justify-end gap-1 pb-2.5 text-2xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                    :class="
                        isActive(item)
                            ? 'font-semibold text-primary'
                            : 'text-muted-foreground'
                    "
                    :aria-current="isActive(item) ? 'page' : undefined"
                >
                    <span
                        v-if="i === 2"
                        class="-mt-8 flex size-16 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-md ring-4 shadow-black/10 ring-background transition active:scale-[0.96]"
                    >
                        <component
                            :is="item.icon"
                            class="size-7"
                            variant="solid"
                            aria-hidden="true"
                        />
                    </span>
                    <component
                        :is="item.icon"
                        v-else
                        class="size-6 transition-[scale] duration-150 group-active:scale-90"
                        :variant="isActive(item) ? 'solid' : 'line'"
                        aria-hidden="true"
                    />
                    {{ item.title }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
