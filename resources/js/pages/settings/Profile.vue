<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    CloudOffIcon,
    IdCardIcon,
    InfoIcon,
    MailIcon,
    OfficeIcon,
    UniversityIcon,
    UserIcon,
} from 'dafyn/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { getInitials } from '@/composables/useInitials';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'My Profile', href: edit() }],
    },
});

const props = defineProps<{
    // Exactly the HRIS employee fields (docs/cpsu-hris-data.md); null when the account is not linked to HRIS.
    hris: {
        id: number;
        fullname: string | null;
        campus: string | null;
        office: string | null;
        account_status: 'Active' | 'Suspended' | null;
        org_email: string | null;
        gender: string | null;
    } | null;
    source: 'live' | 'saved' | 'unlinked';
    status?: string;
}>();

const page = usePage();
const verified = computed(() =>
    Boolean(page.props.auth.user.email_verified_at),
);

const fields = computed(() =>
    props.hris
        ? [
              {
                  label: 'HRIS employee ID',
                  value: String(props.hris.id),
                  icon: IdCardIcon,
              },
              {
                  label: 'Organization email',
                  value: props.hris.org_email,
                  icon: MailIcon,
              },
              {
                  label: 'Campus',
                  value: props.hris.campus,
                  icon: UniversityIcon,
              },
              { label: 'Office', value: props.hris.office, icon: OfficeIcon },
              { label: 'Gender', value: props.hris.gender, icon: UserIcon },
          ]
        : [],
);
</script>

<template>
    <Head title="My Profile" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Employee profile"
            description="Your record as kept in CPSU HRIS. To correct any detail, contact HR."
        />

        <div
            v-if="!hris"
            class="flex gap-3 rounded-2xl bg-muted/60 p-4 text-sm"
        >
            <InfoIcon class="size-5 shrink-0 text-muted-foreground" />
            <p>
                This account is not linked to an HRIS employee record, so there
                is no employee profile to show.
            </p>
        </div>

        <template v-else>
            <section
                class="flex items-center gap-4 rounded-2xl bg-brand-soft p-4 sm:p-5"
                aria-label="Employee"
            >
                <div
                    class="flex size-14 shrink-0 items-center justify-center rounded-full bg-primary text-lg font-semibold text-primary-foreground sm:size-16"
                    aria-hidden="true"
                >
                    {{ getInitials(hris.fullname ?? '') }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-base font-semibold break-words sm:text-lg">
                        {{ hris.fullname || '—' }}
                    </p>
                    <p class="truncate text-sm text-muted-foreground">
                        {{
                            [hris.office, hris.campus]
                                .filter(Boolean)
                                .join(' · ') || '—'
                        }}
                    </p>
                </div>
                <StatusBadge
                    v-if="hris.account_status"
                    class="shrink-0"
                    :status="
                        hris.account_status === 'Active' ? 'active' : 'inactive'
                    "
                    :label="hris.account_status"
                />
            </section>

            <div
                v-if="source === 'saved'"
                class="flex gap-3 rounded-2xl bg-muted/60 p-4 text-sm"
                role="status"
            >
                <CloudOffIcon class="size-5 shrink-0 text-muted-foreground" />
                <p>
                    HRIS cannot be reached right now, so this is the copy last
                    received from HRIS. Account status and gender will show once
                    HRIS is back.
                </p>
            </div>

            <dl class="grid gap-3 sm:grid-cols-2">
                <div
                    v-for="field in fields"
                    :key="field.label"
                    class="flex gap-3 rounded-2xl bg-muted/60 p-4"
                >
                    <component
                        :is="field.icon"
                        class="mt-0.5 size-5 shrink-0 text-primary"
                    />
                    <div class="min-w-0">
                        <dt class="text-xs text-muted-foreground">
                            {{ field.label }}
                        </dt>
                        <dd class="text-sm font-medium break-words">
                            {{ field.value || '—' }}
                        </dd>
                    </div>
                </div>
            </dl>
        </template>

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
