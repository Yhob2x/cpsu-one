<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, Link, router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { ScrollIcon as ScrollText } from 'dafyn/vue';
import { ref, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import Pager from '@/components/Pager.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Audit logs', href: appUrl('/admin/audit-logs') },
        ],
    },
});

type Log = {
    id: number;
    when: string | null;
    actor?: string;
    action?: string;
    subject?: string | null;
    properties?: Record<string, unknown> | null;
    event?: string;
    email?: string | null;
    ip_address: string | null;
    user_agent?: string | null;
};

const props = defineProps<{
    type: 'activity' | 'logins';
    logs: Paginated<Log>;
    filters: { search?: string };
}>();

const search = ref(props.filters.search ?? '');
watch(
    search,
    useDebounceFn(() => {
        router.get(
            appUrl('/admin/audit-logs'),
            { type: props.type, search: search.value || undefined },
            { preserveState: true, replace: true },
        );
    }, 300),
);

const when = (iso: string | null) =>
    iso ? new Date(iso).toLocaleString() : '';
const tabClass = (active: boolean) =>
    active
        ? 'border-primary font-medium text-foreground'
        : 'border-transparent text-muted-foreground hover:text-foreground';
</script>

<template>
    <Head title="Audit logs" />

    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-6 md:px-6"
    >
        <Heading
            title="Audit logs"
            description="Append-only record of administrative actions, system launches and sign-in activity."
        />

        <nav class="flex gap-4 border-b" aria-label="Log type">
            <Link
                :href="appUrl('/admin/audit-logs?type=activity')"
                class="-mb-px inline-flex min-h-10 items-center border-b-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset pointer-coarse:min-h-12"
                :class="tabClass(type === 'activity')"
                :aria-current="type === 'activity' ? 'page' : undefined"
            >
                Activity
            </Link>
            <Link
                :href="appUrl('/admin/audit-logs?type=logins')"
                class="-mb-px inline-flex min-h-10 items-center border-b-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset pointer-coarse:min-h-12"
                :class="tabClass(type === 'logins')"
                :aria-current="type === 'logins' ? 'page' : undefined"
            >
                Sign-ins
            </Link>
        </nav>

        <label class="sr-only" for="log-search">Search logs</label>
        <Input
            id="log-search"
            v-model="search"
            type="search"
            :placeholder="
                type === 'logins'
                    ? 'Search email, or event (login, logout, failed)'
                    : 'Search action, e.g. user.created'
            "
            class="max-w-sm"
        />

        <div v-if="logs.data.length" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead
                    class="bg-muted/50 text-xs text-muted-foreground uppercase"
                >
                    <tr v-if="type === 'activity'">
                        <th class="px-4 py-3">When</th>
                        <th class="px-4 py-3">Actor</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="hidden px-4 py-3 md:table-cell">Subject</th>
                        <th class="hidden px-4 py-3 md:table-cell">Details</th>
                        <th class="hidden px-4 py-3 md:table-cell">IP</th>
                    </tr>
                    <tr v-else>
                        <th class="px-4 py-3">When</th>
                        <th class="px-4 py-3">Event</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="hidden px-4 py-3 md:table-cell">IP</th>
                        <th class="hidden px-4 py-3 md:table-cell">Browser</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <template v-if="type === 'activity'">
                        <tr v-for="l in logs.data" :key="l.id">
                            <td class="px-4 py-2 md:whitespace-nowrap">
                                {{ when(l.when) }}
                            </td>
                            <td class="px-4 py-2">{{ l.actor }}</td>
                            <td class="px-4 py-2 font-mono text-xs">
                                {{ l.action }}
                                <div
                                    v-if="l.subject"
                                    class="font-sans text-muted-foreground md:hidden"
                                >
                                    {{ l.subject }}
                                </div>
                            </td>
                            <td class="hidden px-4 py-2 md:table-cell">
                                {{ l.subject ?? '—' }}
                            </td>
                            <td
                                class="hidden max-w-xs truncate px-4 py-2 font-mono text-xs md:table-cell"
                                :title="JSON.stringify(l.properties)"
                            >
                                {{
                                    l.properties
                                        ? JSON.stringify(l.properties)
                                        : '—'
                                }}
                            </td>
                            <td class="hidden px-4 py-2 md:table-cell">
                                {{ l.ip_address }}
                            </td>
                        </tr>
                    </template>
                    <template v-else>
                        <tr v-for="l in logs.data" :key="l.id">
                            <td class="px-4 py-2 md:whitespace-nowrap">
                                {{ when(l.when) }}
                            </td>
                            <td class="px-4 py-2">
                                <StatusBadge :status="l.event ?? ''" />
                            </td>
                            <td class="px-4 py-2">{{ l.email ?? '—' }}</td>
                            <td class="hidden px-4 py-2 md:table-cell">
                                {{ l.ip_address }}
                            </td>
                            <td
                                class="hidden max-w-xs truncate px-4 py-2 text-xs md:table-cell"
                                :title="l.user_agent ?? ''"
                            >
                                {{ l.user_agent }}
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <EmptyState v-else :icon="ScrollText" title="No log entries" />

        <Pager :page="logs" />
    </div>
</template>
