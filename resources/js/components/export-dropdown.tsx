import {
    ChevronDown,
    Download,
    FileSpreadsheet,
    FileText,
} from 'lucide-react';
import React from 'react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import useTranslation from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export interface ExportDropdownProps {
    pdfUrl?: string | null;
    excelUrl?: string | null;
    label?: string;
    align?: 'start' | 'center' | 'end';
    side?: 'top' | 'bottom' | 'left' | 'right';
    sideOffset?: number;
    className?: string;
    size?: 'default' | 'sm' | 'lg' | 'icon';
    variant?: 'default' | 'outline' | 'secondary' | 'ghost';
    disabled?: boolean;
}

export function ExportDropdown({
    pdfUrl,
    excelUrl,
    label,
    align = 'end',
    side = 'bottom',
    sideOffset = 4,
    className,
    size = 'sm',
    variant = 'outline',
    disabled = false,
}: ExportDropdownProps) {
    const { t } = useTranslation();

    if (!pdfUrl && !excelUrl) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant={variant}
                    size={size}
                    disabled={disabled}
                    className={cn('gap-1.5', className)}
                >
                    <Download className="size-4" />
                    <span>{label ?? t('keywords.export')}</span>
                    <ChevronDown className="size-3.5 opacity-60" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align={align}
                side={side}
                sideOffset={sideOffset}
                collisionPadding={12}
            >
                {pdfUrl && (
                    <DropdownMenuItem asChild>
                        <a
                            href={pdfUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="flex items-center gap-2 cursor-pointer"
                        >
                            <FileText className="size-4 text-rose-500" />
                            <span>{t('keywords.export_pdf')}</span>
                        </a>
                    </DropdownMenuItem>
                )}
                {excelUrl && (
                    <DropdownMenuItem asChild>
                        <a
                            href={excelUrl}
                            className="flex items-center gap-2 cursor-pointer"
                        >
                            <FileSpreadsheet className="size-4 text-emerald-500" />
                            <span>{t('keywords.export_excel')}</span>
                        </a>
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

export default ExportDropdown;
