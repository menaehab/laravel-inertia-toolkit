import { AlertTriangle, Trash2 } from 'lucide-react';
import React from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import useTranslation from '@/hooks/use-translation';

export interface DeleteConfirmDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title?: string;
    description?: string;
    onConfirm: () => void;
    isDeleting?: boolean;
    confirmLabel?: string;
    cancelLabel?: string;
}

export function DeleteConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    onConfirm,
    isDeleting = false,
    confirmLabel,
    cancelLabel,
}: DeleteConfirmDialogProps) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent dir="rtl" className="sm:max-w-md">
                <DialogHeader>
                    <div className="flex items-start gap-3.5 text-right">
                        <div className="flex size-9 shrink-0 items-center justify-center rounded-md border border-border bg-destructive/10 text-destructive">
                            <AlertTriangle className="size-4" />
                        </div>
                        <div className="flex-1 space-y-1">
                            <DialogTitle className="text-base font-semibold text-foreground">
                                {title || t('keywords.delete_confirm_title')}
                            </DialogTitle>
                            {description && (
                                <DialogDescription className="text-sm leading-relaxed text-muted-foreground">
                                    {description}
                                </DialogDescription>
                            )}
                        </div>
                    </div>
                </DialogHeader>

                <DialogFooter className="mt-4 flex flex-row items-center justify-end gap-2">
                    <DialogClose asChild>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={isDeleting}
                            className="h-9 min-w-20 cursor-pointer"
                        >
                            {cancelLabel || t('keywords.cancel')}
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        onClick={onConfirm}
                        disabled={isDeleting}
                        className="h-9 min-w-24 cursor-pointer gap-1.5 font-medium"
                    >
                        <Trash2 className="size-4" />
                        <span>
                            {confirmLabel || t('keywords.confirm_delete')}
                        </span>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export default DeleteConfirmDialog;
