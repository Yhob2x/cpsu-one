<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'My Profile', href: edit() }],
    },
});

const props = defineProps<{
    employee: {
        name: string;
        email: string;
        employee_number: string | null;
        category: string | null;
        employment_status: string | null;
        position_title: string | null;
        campus: string | null;
        office: string | null;
        official_phone: string | null;
        roles: string[];
        last_login_at: string | null;
    };
    status?: string;
    supportContact?: string | null;
}>();

const page = usePage();
const verified = computed(() =>
    Boolean(page.props.auth.user.email_verified_at),
);

const rows = computed(() => [
    ['Full name', props.employee.name],
    ['Institutional email', props.employee.email],
    ['Employee number', props.employee.employee_number],
    ['Employee category', props.employee.category],
    ['Employment status', props.employee.employment_status],
    ['Position', props.employee.position_title],
    ['Campus', props.employee.campus],
    ['Office', props.employee.office],
    ['Official contact number', props.employee.official_phone],
    ['Portal roles', props.employee.roles.join(', ')],
    [
        'Last login',
        props.employee.last_login_at
            ? new Date(props.employee.last_login_at).toLocaleString()
            : null,
    ],
]);
</script>

<template>
    <Head title="My Profile" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Employee profile"
            :description="`Maintained by CPSU ONE administrators. To correct any detail, contact ${supportContact || 'your CPSU ONE administrator'}.`"
        />

        <dl class="divide-y rounded-xl border">
            <div
                v-for="[label, value] in rows"
                :key="label as string"
                class="grid gap-1 px-4 py-3 sm:grid-cols-3"
            >
                <dt class="text-sm text-muted-foreground">{{ label }}</dt>
                <dd class="text-sm sm:col-span-2">{{ value || '—' }}</dd>
            </div>
        </dl>

        <div v-if="!verified" class="text-sm text-muted-foreground">
            Your email address is unverified.
            <Link
                :href="send()"
                as="button"
                class="text-foreground underline underline-offset-4"
            >
                Re-send the verification email.
            </Link>
            <p
                v-if="status === 'verification-link-sent'"
                class="mt-2 font-medium text-primary"
            >
                A new verification link has been sent to your email address.
            </p>
        </div>
    </div>
</template>
