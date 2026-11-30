import { Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Inbox } from 'lucide-react';
import React, { useMemo } from 'react';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import useTranslation from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { PaginatedData, PaginationLink } from '@/types/pagination';

export interface Column<T> {
    id?: string;
    header: React.ReactNode;
    accessorKey?: keyof T;
    cell?: (row: T, index: number) => React.ReactNode;
    className?: string;
    headerClassName?: string;
    align?: 'left' | 'center' | 'right';
    width?: string;
}

export interface DataTableProps<T> {
    columns: Column<T>[];
    data: T[];
    pagination?: PaginatedData<T> | null;
    keyExtractor?: (row: T, index: number) => string | number;
    emptyTitle?: string;
    emptyDescription?: string;
    emptyAction?: React.ReactNode;
    emptyIcon?: React.ElementType;
    className?: string;
    containerClassName?: string;
    showHeader?: boolean;
    showPerPage?: boolean;
    perPageOptions?: number[];
    onPerPageChange?: (perPage: number) => void;
}

export function DataTable<T extends Record<string, any>>({
    columns,
    data,
    pagination,
    keyExtractor,
    emptyTitle,
    emptyDescription,
    emptyAction,
    emptyIcon: EmptyIcon = Inbox,
    className,
    containerClassName,
    showHeader = true,
    showPerPage = true,
    perPageOptions = [10, 25, 50, 100],
    onPerPageChange,
}: DataTableProps<T>) {
    const { t } = useTranslation();

    const getAlignmentClass = (align?: 'left' | 'center' | 'right') => {
        switch (align) {
            case 'center':
                return 'text-center';
            case 'left':
                return 'text-left';
            case 'right':
            default:
                return 'text-right';
        }
    };

    const handlePerPageChange = (value: string) => {
        const num = Number(value);
        if (onPerPageChange) {
            onPerPageChange(num);
            return;
        }

        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('per_page', value);
        currentUrl.searchParams.set('page', '1');

        router.get(
            currentUrl.pathname + currentUrl.search,
            {},
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    };

    const hasPaginationFooter = pagination && (pagination.total > 0 || (pagination.links && pagination.links.length > 0));

    return (
        <div className={cn('flex flex-col', containerClassName)}>
            <div className={cn('overflow-x-auto', className)}>
                <Table>
                    {showHeader && (
                        <TableHeader>
                            <TableRow>
                                {columns.map((column, colIdx) => (
                                    <TableHead
                                        key={
                                            column.id ||
                                            String(column.accessorKey) ||
                                            colIdx
                                        }
                                        style={
                                            column.width
                                                ? { width: column.width }
                                                : undefined
                                        }
                                        className={cn(
                                            getAlignmentClass(column.align),
                                            column.headerClassName,
                                        )}
                                    >
                                        {column.header}
                                    </TableHead>
                                ))}
                            </TableRow>
                        </TableHeader>
                    )}
                    <TableBody>
                        {data && data.length > 0 ? (
                            data.map((row, rowIdx) => {
                                const rowKey = keyExtractor
                                    ? keyExtractor(row, rowIdx)
                                    : (row.id ?? rowIdx);

                                return (
                                    <TableRow key={rowKey}>
                                        {columns.map((column, colIdx) => {
                                            const cellContent = column.cell
                                                ? column.cell(row, rowIdx)
                                                : column.accessorKey
                                                    ? String(
                                                        row[
                                                        column.accessorKey
                                                        ] ?? '',
                                                    )
                                                    : null;

                                            return (
                                                <TableCell
                                                    key={
                                                        column.id ||
                                                        String(
                                                            column.accessorKey,
                                                        ) ||
                                                        colIdx
                                                    }
                                                    className={cn(
                                                        getAlignmentClass(
                                                            column.align,
                                                        ),
                                                        column.className,
                                                    )}
                                                >
                                                    {cellContent}
                                                </TableCell>
                                            );
                                        })}
                                    </TableRow>
                                );
                            })
                        ) : (
                            <TableRow>
                                <TableCell
                                    colSpan={columns.length}
                                    className="h-64 text-center"
                                >
                                    <div className="flex flex-col items-center justify-center gap-3 py-8 text-center">
                                        <div className="flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                            <EmptyIcon className="size-6" />
                                        </div>
                                        <div className="space-y-1">
                                            <p className="font-semibold text-foreground">
                                                {emptyTitle ||
                                                    t(
                                                        'keywords.no_users_found',
                                                    )}
                                            </p>
                                            {emptyDescription && (
                                                <p className="max-w-sm text-xs text-muted-foreground">
                                                    {emptyDescription}
                                                </p>
                                            )}
                                        </div>
                                        {emptyAction && (
                                            <div className="mt-2">
                                                {emptyAction}
                                            </div>
                                        )}
                                    </div>
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>

            {/* Pagination Footer */}
            {hasPaginationFooter && (
                <div className="flex flex-col items-center justify-between gap-4 border-t border-border/60 p-4 sm:flex-row">
                    <div className="flex flex-wrap items-center gap-4 text-xs text-muted-foreground">
                        <span className="whitespace-nowrap">
                            {t('keywords.showing_results', {
                                from: pagination.from ?? (pagination.total > 0 ? 1 : 0),
                                to: pagination.to ?? pagination.total,
                                total: pagination.total,
                            })}
                        </span>

                        {showPerPage && (
                            <div className="flex items-center gap-2 shrink-0">
                                <span className="whitespace-nowrap">{t('keywords.rows_per_page')}:</span>
                                <Select
                                    value={String(pagination.per_page ?? 10)}
                                    onValueChange={handlePerPageChange}
                                >
                                    <SelectTrigger size="sm" className="h-8 w-[76px] shrink-0 text-xs">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent side="top" align="center">
                                        {Array.from(new Set([...perPageOptions, pagination.per_page ?? 10]))
                                            .sort((a, b) => a - b)
                                            .map((opt) => (
                                                <SelectItem
                                                    key={opt}
                                                    value={String(opt)}
                                                    className="text-xs"
                                                >
                                                    {opt}
                                                </SelectItem>
                                            ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        )}
                    </div>

                    {pagination.links && pagination.links.length > 0 && (
                        <div className="flex flex-wrap items-center gap-1">
                            {pagination.links.map(
                                (link: PaginationLink, idx: number) => {
                                    const isPrevious = idx === 0;
                                    const isNext =
                                        idx === pagination.links.length - 1;
                                    const isEllipsis =
                                        link.label === '...' ||
                                        link.label === '&hellip;' ||
                                        link.label.includes('...');

                                    if (isEllipsis) {
                                        return (
                                            <span
                                                key={`ellipsis-${idx}`}
                                                className="flex size-8 items-center justify-center text-xs text-muted-foreground select-none"
                                            >
                                                …
                                            </span>
                                        );
                                    }

                                    if (isPrevious) {
                                        const disabled = !link.url;
                                        const content = (
                                            <span className="flex items-center gap-1">
                                                <ChevronLeft className="size-4 rtl:rotate-180" />
                                                <span>
                                                    {t('keywords.previous')}
                                                </span>
                                            </span>
                                        );

                                        return disabled ? (
                                            <Button
                                                key="prev"
                                                variant="outline"
                                                size="sm"
                                                disabled
                                                className="h-8 px-2.5 text-xs opacity-50 cursor-not-allowed"
                                            >
                                                {content}
                                            </Button>
                                        ) : (
                                            <Button
                                                key="prev"
                                                variant="outline"
                                                size="sm"
                                                asChild
                                                className="h-8 px-2.5 text-xs hover:bg-muted"
                                            >
                                                <Link
                                                    href={link.url!}
                                                    preserveScroll
                                                    preserveState
                                                >
                                                    {content}
                                                </Link>
                                            </Button>
                                        );
                                    }

                                    if (isNext) {
                                        const disabled = !link.url;
                                        const content = (
                                            <span className="flex items-center gap-1">
                                                <span>{t('keywords.next')}</span>
                                                <ChevronRight className="size-4 rtl:rotate-180" />
                                            </span>
                                        );

                                        return disabled ? (
                                            <Button
                                                key="next"
                                                variant="outline"
                                                size="sm"
                                                disabled
                                                className="h-8 px-2.5 text-xs opacity-50 cursor-not-allowed"
                                            >
                                                {content}
                                            </Button>
                                        ) : (
                                            <Button
                                                key="next"
                                                variant="outline"
                                                size="sm"
                                                asChild
                                                className="h-8 px-2.5 text-xs hover:bg-muted"
                                            >
                                                <Link
                                                    href={link.url!}
                                                    preserveScroll
                                                    preserveState
                                                >
                                                    {content}
                                                </Link>
                                            </Button>
                                        );
                                    }

                                    const cleanLabel =
                                        link.label.replace(/&[a-z0-9#]+;/gi, '').trim() ||
                                        link.label;

                                    if (!link.url || link.active) {
                                        return (
                                            <Button
                                                key={idx}
                                                variant={link.active ? 'default' : 'outline'}
                                                size="sm"
                                                disabled={!link.url && !link.active}
                                                className={cn(
                                                    'size-8 min-w-8 p-0 text-xs font-medium',
                                                    link.active &&
                                                    'bg-primary text-primary-foreground font-semibold shadow-xs hover:bg-primary/90 pointer-events-none',
                                                )}
                                            >
                                                {cleanLabel}
                                            </Button>
                                        );
                                    }

                                    return (
                                        <Button
                                            key={idx}
                                            variant="outline"
                                            size="sm"
                                            asChild
                                            className="size-8 min-w-8 p-0 text-xs font-medium hover:bg-muted"
                                        >
                                            <Link
                                                href={link.url}
                                                preserveScroll
                                                preserveState
                                            >
                                                {cleanLabel}
                                            </Link>
                                        </Button>
                                    );
                                },
                            )}
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}

export default DataTable;
