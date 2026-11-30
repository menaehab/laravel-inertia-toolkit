import { usePage } from '@inertiajs/react';
import type { Auth } from '@/types';

interface PagePropsWithAuth {
    auth?: Auth;
    [key: string]: unknown;
}

export function usePermission() {
    const { auth } = usePage<PagePropsWithAuth>().props;
    const permissions = (auth?.permissions as string[]) || [];

    const can = (permission?: string): boolean => {
        if (!permission) {
            return true;
        }
        return permissions.includes(permission);
    };

    const canAny = (perms?: string[]): boolean => {
        if (!perms || perms.length === 0) {
            return true;
        }
        return perms.some((p) => permissions.includes(p));
    };

    const canAll = (perms?: string[]): boolean => {
        if (!perms || perms.length === 0) {
            return true;
        }
        return perms.every((p) => permissions.includes(p));
    };

    return {
        permissions,
        can,
        canAny,
        canAll,
    };
}

export default usePermission;

