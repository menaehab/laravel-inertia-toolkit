import { router } from '@inertiajs/react';
import { RotateCcw, Search, X } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import useTranslation from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export interface TableFiltersProps {
    title?: string;
    description?: string;
    searchRoute: string;
    searchPlaceholder?: string;
    initialSearch?: string | null;
    extraFilters?: Record<string, any>;
    children?: React.ReactNode;
    className?: string;
}

export function TableFilters({
    title,
    description,
    searchRoute,
    searchPlaceholder,
    initialSearch = '',
    extraFilters = {},
    children,
    className,
}: TableFiltersProps) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(initialSearch || '');

    useEffect(() => {
        setSearch(initialSearch || '');
    }, [initialSearch]);

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(
            searchRoute,
            {
                ...extraFilters,
                search: search.trim() ? search.trim() : undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    };

    const handleReset = () => {
        setSearch('');
        router.get(
            searchRoute,
            {},
            {
                preserveState: false,
                preserveScroll: true,
            },
        );
    };

    const hasActiveFilters = Boolean(
        (initialSearch && initialSearch.trim() !== '') ||
        Object.values(extraFilters).some(
            (val) => val !== undefined && val !== null && val !== '' && val !== 'all',
        ),
    );

    return (
        <CardHeader className={cn('pb-4', className)}>
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                {(title || description) && (
                    <div className="shrink-0 space-y-0.5">
                        {title && (
                            <CardTitle className="text-base font-semibold">{title}</CardTitle>
                        )}
                        {description && (
                            <CardDescription className="text-xs text-muted-foreground">{description}</CardDescription>
                        )}
                    </div>
                )}

                <div className="flex flex-wrap items-center gap-2">
                    {children}

                    <form
                        onSubmit={handleSearch}
                        className="flex items-center gap-2 shrink-0"
                    >
                        <div className="relative w-full sm:w-48">
                            <Search className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={
                                    searchPlaceholder || t('keywords.search')
                                }
                                className="h-9.5 pr-9 pl-8 text-xs sm:text-sm pt-1 pb-1.5 leading-normal"
                            />
                            {search && (
                                <button
                                    type="button"
                                    onClick={() => setSearch('')}
                                    className="absolute top-1/2 left-2.5 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                >
                                    <X className="size-3.5" />
                                </button>
                            )}
                        </div>

                        <Button
                            type="submit"
                            size="sm"
                            variant="default"
                            className="h-9.5 shrink-0 gap-1.5 px-3 text-xs"
                        >
                            <Search className="size-3.5" />
                            <span className="whitespace-nowrap">{t('keywords.search')}</span>
                        </Button>

                        {hasActiveFilters && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={handleReset}
                                className="h-9.5 shrink-0 gap-1.5 px-2.5 text-xs text-muted-foreground hover:text-foreground"
                            >
                                <RotateCcw className="size-3.5" />
                                <span className="whitespace-nowrap">{t('keywords.reset')}</span>
                            </Button>
                        )}
                    </form>
                </div>
            </div>
        </CardHeader>
    );
}

export default TableFilters;
