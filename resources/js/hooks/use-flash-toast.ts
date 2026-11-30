import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import type { FlashToast } from '@/types/ui';

interface FlashProps {
    success?: string | null;
    error?: string | null;
    info?: string | null;
    warning?: string | null;
    toast?: FlashToast | null;
}

// Module-level reference to prevent duplicate toasts if multiple components
// (e.g. Layout + Page) call useFlashToast() during the same render/visit.
let lastHandledFlash: FlashProps | null = null;

export function useFlashToast(): void {
    const page = usePage<{ flash?: FlashProps }>();
    const flash = page.props?.flash;

    useEffect(() => {
        if (!flash || flash === lastHandledFlash) {
            return;
        }

        const hasContent =
            Boolean(flash.success) ||
            Boolean(flash.error) ||
            Boolean(flash.info) ||
            Boolean(flash.warning) ||
            Boolean(flash.toast?.message);

        if (!hasContent) {
            return;
        }

        lastHandledFlash = flash;

        if (flash.success) {
            toast.success(flash.success);
        }

        if (flash.error) {
            toast.error(flash.error);
        }

        if (flash.warning) {
            toast.warning(flash.warning);
        }

        if (flash.info) {
            toast.info(flash.info);
        }

        if (flash.toast?.message) {
            const type = flash.toast.type || 'info';
            toast[type](flash.toast.message);
        }
    }, [flash]);
}
