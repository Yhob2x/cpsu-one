<script setup lang="ts">
import { appUrl } from '@/lib/url';
import { Head, Link } from '@inertiajs/vue3';
import { AppWindowIcon as AppWindow } from 'dafyn/vue';
import EmptyState from '@/components/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'System directory', href: appUrl('/admin/systems') },
        ],
    },
});

defineProps<{
    systems: {
        id: number;
        code: string;
        name: string;
        category: string | null;
        access_type: string;
        status: string;
        integration_method: string;
        is_visible: boolean;
        authorized_users_count: number;
    }[];
    integrationMethods: Record<string, string>;
}>();

const accessLabel = (s: {
    access_type: string;
    authorized_users_count: number;
}) =>
    s.access_type === 'all_employees'
        ? 'All employees'
        : `${s.authorized_users_count} assigned`;
</script>

<template>
    <Head title="System directory" />

    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-6 md:px-6"
    >
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="System directory"
                description="Register university systems and decide who may open them. Registration and authorization here do not create accounts in those systems."
            />
            <Button as-child
                ><Link :href="appUrl('/admin/systems/create')"
                    >Register system</Link
                ></Button
            >
        </div>

        <div v-if="systems.length" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead
                    class="bg-muted/50 text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="px-4 py-3">System</th>
                        <th class="hidden px-4 py-3 md:table-cell">Access</th>
                        <th class="hidden px-4 py-3 md:table-cell">
                            Integration
                        </th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="s in systems" :key="s.id">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ s.name }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ s.code }} ·
                                {{ s.category ?? 'Uncategorized' }}
                                <template v-if="!s.is_visible">
                                    · hidden</template
                                >
                            </div>
                            <!-- Phones: the hidden columns, as one line under the name -->
                            <div
                                class="text-xs text-muted-foreground md:hidden"
                            >
                                {{ accessLabel(s) }} ·
                                {{
                                    integrationMethods[s.integration_method] ??
                                    s.integration_method
                                }}
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            {{ accessLabel(s) }}
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            {{
                                integrationMethods[s.integration_method] ??
                                s.integration_method
                            }}
                        </td>
                        <td class="px-4 py-3">
                            <StatusBadge :status="s.status" />
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Link
                                :href="appUrl(`/admin/systems/${s.id}/edit`)"
                                class="inline-flex min-h-10 items-center justify-center rounded-md px-2 text-primary underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:min-h-12 pointer-coarse:min-w-12"
                                >Manage<span class="sr-only">
                                    {{ s.name }}</span
                                ></Link
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else :icon="AppWindow" title="No systems registered" />
    </div>
</template>
