<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Link, router } from '@inertiajs/vue3';
import {
    LifebuoyIcon as Lifebuoy,
    LogOutIcon as LogOut,
    PaintBrushIcon as PaintBrush,
    ShieldCheckIcon as ShieldCheck,
    UserIcon as UserRound,
} from 'dafyn/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useAdminNav } from '@/composables/useAdminNav';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { logout } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    { title: 'Profile', href: editProfile(), icon: UserRound },
    { title: 'Security', href: editSecurity(), icon: ShieldCheck },
    { title: 'Appearance', href: editAppearance(), icon: PaintBrush },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
const adminNavItems = useAdminNav();
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-4 py-6 md:px-6">
        <Heading
            class="mb-6"
            title="Account"
            description="Your HRIS details, sign-in security and display preferences."
        />

        <div class="flex flex-col lg:flex-row lg:space-x-12">
            <aside class="w-full max-w-xl space-y-6 lg:w-48">
                <nav
                    class="flex flex-col space-y-1 space-x-0"
                    aria-label="Settings"
                >
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        variant="ghost"
                        :class="[
                            'h-11 w-full justify-start md:h-9',
                            { 'bg-muted': isCurrentOrParentUrl(item.href) },
                        ]"
                        as-child
                    >
                        <Link :href="item.href">
                            <component
                                :is="item.icon"
                                class="h-5 w-5 md:h-4 md:w-4"
                            />
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>

                <!-- Mobile has no sidebar: admin links and log out sit with the settings links, above the fold -->
                <nav
                    v-if="adminNavItems.length"
                    class="flex flex-col space-y-1 md:hidden"
                    aria-label="Administration"
                >
                    <h2
                        class="px-3 pb-1 text-xs font-medium text-muted-foreground"
                    >
                        Administration
                    </h2>
                    <Button
                        v-for="item in adminNavItems"
                        :key="toUrl(item.href)"
                        variant="ghost"
                        class="h-11 w-full justify-start"
                        as-child
                    >
                        <Link :href="item.href">
                            <component :is="item.icon" class="h-5 w-5" />
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>

                <Button
                    variant="ghost"
                    class="h-11 w-full justify-start md:hidden"
                    as-child
                >
                    <Link :href="appUrl('/help')">
                        <Lifebuoy class="h-5 w-5" aria-hidden="true" />
                        Help
                    </Link>
                </Button>

                <Button
                    variant="outline"
                    class="h-11 w-full text-destructive md:hidden"
                    as-child
                >
                    <Link
                        :href="logout()"
                        as="button"
                        data-test="mobile-logout-button"
                        @click="router.flushAll()"
                    >
                        <LogOut class="h-5 w-5" />
                        Sign out
                    </Link>
                </Button>
            </aside>

            <Separator class="my-6 lg:hidden" />

            <div class="flex-1 md:max-w-2xl">
                <section class="max-w-xl space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
