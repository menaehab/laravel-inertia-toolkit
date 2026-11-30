import { Check, ChevronsUpDown, Search } from 'lucide-react';
import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import useTranslation from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export interface SearchableSelectOption {
    value: string;
    label: string;
}

interface SearchableSelectProps {
    id?: string;
    value: string;
    onValueChange: (value: string) => void;
    options: SearchableSelectOption[];
    placeholder?: string;
    disabled?: boolean;
    className?: string;
    triggerClassName?: string;
}

export function SearchableSelect({
    id,
    value,
    onValueChange,
    options,
    placeholder,
    disabled = false,
    className,
    triggerClassName,
}: SearchableSelectProps) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const containerRef = useRef<HTMLDivElement>(null);
    const searchRef = useRef<HTMLInputElement>(null);

    const selectedOption = options.find((option) => option.value === value);

    const filteredOptions = useMemo(() => {
        const normalizedQuery = query.trim();
        if (!normalizedQuery) {
            return options;
        }
        return options.filter((option) =>
            option.label.includes(normalizedQuery),
        );
    }, [options, query]);

    useEffect(() => {
        if (!open) {
            return;
        }

        const handlePointerDown = (event: MouseEvent) => {
            if (
                containerRef.current &&
                !containerRef.current.contains(event.target as Node)
            ) {
                setOpen(false);
            }
        };

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('mousedown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [open ]);

    useEffect(() => {
        if (open) {
            setQuery('');
            searchRef.current?.focus();
        }
    }, [open ]);

    const handleSelect = (optionValue: string) => {
        onValueChange(optionValue);
        setOpen(false);
    };

    return (
        <div ref={containerRef} className={cn('relative w-full', className)}>
            <Button
                id={id}
                type="button"
                variant="outline"
                disabled={disabled}
                onClick={() => setOpen((prev) => !prev)}
                className={cn('w-full justify-between font-normal', triggerClassName)}
            >
                <span className="min-w-0 flex-1 truncate text-start">
                    {selectedOption
                        ? selectedOption.label
                        : (placeholder ?? '')}
                </span>
                <ChevronsUpDown className="ms-2 size-4 shrink-0 opacity-50" />
            </Button>

            {open && !disabled && (
                <div className="absolute start-0 end-0 top-full z-50 mt-1 overflow-hidden rounded-md border border-border bg-popover shadow-md">
                    <div className="flex items-center gap-2 border-b border-border p-2">
                        <Search className="size-4 shrink-0 text-muted-foreground" />
                        <Input
                            ref={searchRef}
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder={t('keywords.search')}
                            className="h-8 border-0 shadow-none focus-visible:ring-0"
                        />
                    </div>

                    <div className="max-h-56 overflow-y-auto p-1">
                        {filteredOptions.length === 0 ? (
                            <p className="px-2 py-6 text-center text-xs text-muted-foreground">
                                {t('keywords.no_search_results')}
                            </p>
                        ) : (
                            filteredOptions.map((option) => {
                                const isSelected = option.value === value;
                                return (
                                    <button
                                        key={option.value}
                                        type="button"
                                        onClick={() => handleSelect(option.value)}
                                        className={cn(
                                            'flex w-full cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-start text-sm transition-colors hover:bg-accent hover:text-accent-foreground',
                                            isSelected &&
                                                'bg-accent/60 font-medium',
                                        )}
                                    >
                                        <Check
                                            className={cn(
                                                'size-4 shrink-0',
                                                isSelected
                                                    ? 'opacity-100'
                                                    : 'opacity-0',
                                            )}
                                        />
                                        <span className="truncate">
                                            {option.label}
                                        </span>
                                    </button>
                                );
                            })
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}

export default SearchableSelect;
