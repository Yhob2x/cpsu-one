<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDownIcon as ChevronDown } from 'dafyn/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useAdminNav } from '@/composables/useAdminNav';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useInitials } from '@/composables/useInitials';
import { humanize } from '@/lib/humanize';
import { dashboard } from '@/routes';

const page = usePage();
const user = computed(() => page.props.auth.user);
const { getInitials } = useInitials();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const adminNav = useAdminNav();

// Employee pages; My profile lives in the account menu on the right.
const nav = computed(() => [
    { title: 'Dashboard', href: dashboard().url, exact: true },
    { title: 'Services', href: appUrl('/systems') },
    ...(page.props.teams.enabled
        ? [{ title: 'Messages', href: appUrl('/chat') }]
        : []),
    { title: 'Updates', href: appUrl('/announcements') },
    { title: 'Scan', href: appUrl('/scan') },
    { title: 'Help', href: appUrl('/help') },
]);
const isActive = (item: { href: string; exact?: boolean }) =>
    item.exact ? isCurrentUrl(item.href) : isCurrentOrParentUrl(item.href);
const adminActive = computed(() => isCurrentOrParentUrl(appUrl('/admin')));

const link =
    'relative inline-flex h-full items-center px-3 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold focus-visible:ring-inset';
</script>

<template>
    <header
        class="sticky top-0 z-40 bg-topbar pt-[env(safe-area-inset-top)] text-topbar-foreground"
    >
        <div
            class="mx-auto flex h-14 w-full max-w-7xl items-center gap-2 px-4 md:gap-6 md:px-6"
        >
            <Link
                :href="dashboard()"
                class="-ml-1 flex shrink-0 items-center gap-2.5 rounded-md p-1 focus-visible:ring-2 focus-visible:ring-gold focus-visible:outline-none"
                aria-label="CPSU ONE home"
            >
                <AppLogoIcon class="size-8" alt="" />
                <span class="text-base font-semibold tracking-tight"
                    >CPSU ONE</span
                >
            </Link>

            <nav
                aria-label="Primary"
                class="flex h-full items-stretch max-md:hidden"
            >
                <Link
                    v-for="item in nav"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        link,
                        isActive(item)
                            ? 'text-topbar-foreground'
                            : 'text-topbar-foreground/70 hover:text-topbar-foreground',
                    ]"
                    :aria-current="isActive(item) ? 'page' : undefined"
                >
                    {{ item.title }}
                    <span
                        v-if="isActive(item)"
                        class="absolute inset-x-3 bottom-0 h-0.5 rounded-full bg-gold"
                        aria-hidden="true"
                    />
                </Link>

                <DropdownMenu v-if="adminNav.length">
                    <DropdownMenuTrigger
                        :class="[
                            link,
                            'gap-1',
                            adminActive
                                ? 'text-topbar-foreground'
                                : 'text-topbar-foreground/70 hover:text-topbar-foreground data-[state=open]:text-topbar-foreground',
                        ]"
                    >
                        Admin
                        <ChevronDown class="size-3.5" aria-hidden="true" />
                        <span
                            v-if="adminActive"
                            class="absolute inset-x-3 bottom-0 h-0.5 rounded-full bg-gold"
                            aria-hidden="true"
                        />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="start" class="w-60">
                        <DropdownMenuItem
                            v-for="item in adminNav"
                            :key="item.title"
                            as-child
                        >
                            <Link
                                :href="item.href"
                                class="w-full cursor-pointer"
                                :aria-current="
                                    isCurrentOrParentUrl(item.href)
                                        ? 'page'
                                        : undefined
                                "
                            >
                                <component
                                    :is="item.icon"
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                {{ item.title }}
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </nav>

            <DropdownMenu>
                <DropdownMenuTrigger
                    class="ml-auto flex items-center gap-2 rounded-full p-1 pr-2 transition-[background-color,scale] duration-150 hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-gold focus-visible:outline-none active:scale-[0.96] data-[state=open]:bg-white/10"
                    :aria-label="`Account menu for ${humanize(user.name)}`"
                    data-test="account-menu-button"
                >
                    <Avatar class="size-8">
                        <AvatarImage
                            v-if="user.avatar"
                            :src="user.avatar"
                            alt=""
                        />
                        <AvatarFallback
                            class="bg-gold text-xs font-semibold text-gold-foreground"
                        >
                            {{ getInitials(user.name) }}
                        </AvatarFallback>
                    </Avatar>
                    <span
                        class="max-w-40 truncate text-sm font-medium max-lg:hidden"
                        >{{ humanize(user.name) }}</span
                    >
                    <ChevronDown
                        class="size-3.5 opacity-70 max-lg:hidden"
                        aria-hidden="true"
                    />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-64">
                    <UserMenuContent :user="user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </header>
</template>
