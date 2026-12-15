import { usePage } from '@inertiajs/vue3';

/** Hides UI the user cannot use. The server enforces the same permissions on every route. */
export function usePermissions() {
    const page = usePage();

    const can = (permission: string): boolean => {
        const granted = page.props.auth.permissions ?? [];

        return granted.includes('*') || granted.includes(permission);
    };

    return { can };
}
