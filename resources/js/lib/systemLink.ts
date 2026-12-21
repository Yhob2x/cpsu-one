import { appUrl } from '@/lib/url';
import type { SystemCard } from '@/types';

/**
 * Where a system card points; both routes go through the audited launch route.
 * "CPSU ONE sign-in" systems open in the in-app tab viewer, never leaving CPSU ONE's URL (the PWA).
 * Their login holds inside the frame only when CPSU ONE runs on a cpsu.edu.ph address (docs/07).
 * Other systems open in a new tab. No href: the system is not active.
 */
export function systemLink(s: SystemCard): { href?: string; inApp: boolean } {
    const inApp = s.integration_method === 'cpsu_one';

    return {
        href:
            s.status !== 'active'
                ? undefined
                : inApp
                  ? appUrl(`/systems/${s.id}/view`)
                  : appUrl(`/systems/${s.id}/launch`),
        inApp,
    };
}
