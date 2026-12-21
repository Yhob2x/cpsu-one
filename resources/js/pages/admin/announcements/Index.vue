<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, Link, router } from '@inertiajs/vue3';
import { MegaphoneIcon as Megaphone } from 'dafyn/vue';
import ConfirmAction from '@/components/ConfirmAction.vue';
import EmptyState from '@/components/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import Pager from '@/components/Pager.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Announcements', href: appUrl('/admin/announcements') },
        ],
    },
});

type Row = {
    id: number;
    title: string;
    category: string;
    published_at: string | null;
    expires_at: string | null;
    reads: number;
};

defineProps<{ announcements: Paginated<Row> }>();

const state = (a: Row) => {
    const now = Date.now();
    if (!a.published_at) return 'draft';
    if (new Date(a.published_at).getTime() > now) return 'scheduled';
    if (a.expires_at && new Date(a.expires_at).getTime() <= now)
        return 'expired';
    return 'active';
};

const destroy = (id: number, done: () => void) =>
    router.delete(appUrl(`/admin/announcements/${id}`), {
        preserveScroll: true,
        onFinish: done,
    });
</script>

<template>
    <Head title="Announcements" />

    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-6 md:px-6"
    >
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Announcements"
                description="Publish announcements to the whole university. Employees see them under Updates."
            />
            <Button as-child
                ><Link :href="appUrl('/admin/announcements/create')"
                    >New announcement</Link
                ></Button
            >
        </div>

        <div
            v-if="announcements.data.length"
            class="overflow-x-auto rounded-2xl border"
        >
            <table class="w-full text-left text-sm">
                <thead
                    class="bg-muted/50 text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="px-4 py-3">Title</th>
                        <th class="px-4 py-3">State</th>
                        <th class="px-4 py-3">Reads</th>
                        <th class="px-4 py-3">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="a in announcements.data" :key="a.id">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ a.title }}</div>
                            <div
                                class="text-xs text-muted-foreground capitalize"
                            >
                                {{ a.category }}
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <StatusBadge :status="state(a)" />
                        </td>
                        <td class="px-4 py-3">{{ a.reads }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <Button variant="ghost" size="sm" as-child>
                                    <Link
                                        :href="
                                            appUrl(
                                                `/admin/announcements/${a.id}/edit`,
                                            )
                                        "
                                        >Edit</Link
                                    >
                                </Button>
                                <ConfirmAction
                                    title="Delete announcement"
                                    :description="`“${a.title}” and its read records will be permanently deleted.`"
                                    confirm-label="Delete"
                                    @confirm="(done) => destroy(a.id, done)"
                                >
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        class="text-destructive"
                                        >Delete</Button
                                    >
                                </ConfirmAction>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else :icon="Megaphone" title="No announcements yet" />

        <Pager :page="announcements" />
    </div>
</template>
