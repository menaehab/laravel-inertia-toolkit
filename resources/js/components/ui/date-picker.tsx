import { Calendar as CalendarIcon, ChevronLeft, ChevronRight, X } from 'lucide-react';
import React, { useEffect, useMemo, useRef, useState } from 'react';
import useTranslation from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export interface DatePickerProps {
    id?: string;
    value?: string | null;
    onChange: (value: string) => void;
    placeholder?: string;
    disabled?: boolean;
    required?: boolean;
    clearable?: boolean;
    min?: string;
    max?: string;
    className?: string;
    triggerClassName?: string;
    'aria-invalid'?: boolean;
}

function parseYmd(value?: string | null): Date | null {
    if (!value) {
        return null;
    }
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value.trim());
    if (!match) {
        return null;
    }
    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);
    const date = new Date(year, month, day);
    if (
        date.getFullYear() !== year ||
        date.getMonth() !== month ||
        date.getDate() !== day
    ) {
        return null;
    }
    return date;
}

function formatYmd(date: Date): string {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

export function DatePicker({
    id,
    value,
    onChange,
    placeholder,
    disabled = false,
    required = false,
    clearable,
    min,
    max,
    className,
    triggerClassName,
    'aria-invalid': ariaInvalid,
}: DatePickerProps) {
    const { t } = useTranslation();
    const canClear = clearable ?? !required;

    const selectedDate = useMemo(() => parseYmd(value), [value]);
    const today = useMemo(() => {
        const now = new Date();
        return new Date(now.getFullYear(), now.getMonth(), now.getDate());
    }, []);

    const [open, setOpen] = useState(false);
    const [viewYear, setViewYear] = useState<number>(
        () => (selectedDate ?? today).getFullYear(),
    );
    const [viewMonth, setViewMonth] = useState<number>(
        () => (selectedDate ?? today).getMonth(),
    );
    const [coords, setCoords] = useState<{
        top: number;
        left: number;
        openUp: boolean;
    }>({ top: 0, left: 0, openUp: false });

    const containerRef = useRef<HTMLDivElement>(null);
    const popoverRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (selectedDate) {
            setViewYear(selectedDate.getFullYear());
            setViewMonth(selectedDate.getMonth());
        }
    }, [selectedDate]);

    const updatePosition = () => {
        if (!containerRef.current) {
            return;
        }
        const rect = containerRef.current.getBoundingClientRect();
        const popoverHeight = 340;
        const popoverWidth = 296;
        const spaceBelow = window.innerHeight - rect.bottom;
        const openUp = spaceBelow < popoverHeight && rect.top > popoverHeight;

        const isRtl = document.documentElement.dir === 'rtl';
        let left = isRtl ? rect.right - popoverWidth : rect.left;
        left = Math.max(8, Math.min(left, window.innerWidth - popoverWidth - 8));

        const top = openUp ? rect.top - popoverHeight - 6 : rect.bottom + 6;
        setCoords({ top: Math.max(8, top), left, openUp });
    };

    useEffect(() => {
        if (!open) {
            return;
        }

        updatePosition();

        const handlePointerDown = (event: MouseEvent) => {
            const target = event.target as Node;
            if (
                containerRef.current?.contains(target) ||
                popoverRef.current?.contains(target)
            ) {
                return;
            }
            setOpen(false);
        };

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        };

        const handleScrollOrResize = () => {
            updatePosition();
        };

        document.addEventListener('mousedown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);
        window.addEventListener('resize', handleScrollOrResize);
        window.addEventListener('scroll', handleScrollOrResize, true);

        return () => {
            document.removeEventListener('mousedown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
            window.removeEventListener('resize', handleScrollOrResize);
            window.removeEventListener('scroll', handleScrollOrResize, true);
        };
    }, [open]);

    const monthNames = useMemo(
        () => [
            t('keywords.january'),
            t('keywords.february'),
            t('keywords.march'),
            t('keywords.april'),
            t('keywords.may'),
            t('keywords.june'),
            t('keywords.july'),
            t('keywords.august'),
            t('keywords.september'),
            t('keywords.october'),
            t('keywords.november'),
            t('keywords.december'),
        ],
        [t],
    );

    const weekDays = useMemo(
        () => ['س', 'ح', 'ن', 'ث', 'ر', 'خ', 'ج'],
        [],
    );

    const years = useMemo(() => {
        const current = today.getFullYear();
        const minYear = min ? Number(min.slice(0, 4)) : 1940;
        const maxYear = max ? Number(max.slice(0, 4)) : current + 10;
        const list: number[] = [];
        for (let y = maxYear; y >= minYear; y--) {
            list.push(y);
        }
        return list;
    }, [today, min, max]);

    const calendarDays = useMemo(() => {
        const firstDay = new Date(viewYear, viewMonth, 1);
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        // Saturday = 0, Sunday = 1, ..., Friday = 6
        const startOffset = (firstDay.getDay() + 1) % 7;

        const cells: Array<{ date: Date; inMonth: boolean }> = [];
        for (let i = startOffset - 1; i >= 0; i--) {
            cells.push({
                date: new Date(viewYear, viewMonth, -i),
                inMonth: false,
            });
        }
        for (let d = 1; d <= daysInMonth; d++) {
            cells.push({
                date: new Date(viewYear, viewMonth, d),
                inMonth: true,
            });
        }
        while (cells.length % 7 !== 0) {
            const nextDay = cells.length - startOffset - daysInMonth + 1;
            cells.push({
                date: new Date(viewYear, viewMonth + 1, nextDay),
                inMonth: false,
            });
        }
        return cells;
    }, [viewYear, viewMonth]);

    const isDateDisabled = (date: Date) => {
        const ymd = formatYmd(date);
        if (min && ymd < min) {
            return true;
        }
        if (max && ymd > max) {
            return true;
        }
        return false;
    };

    const handlePrevMonth = () => {
        if (viewMonth === 0) {
            setViewMonth(11);
            setViewYear((y) => y - 1);
        } else {
            setViewMonth((m) => m - 1);
        }
    };

    const handleNextMonth = () => {
        if (viewMonth === 11) {
            setViewMonth(0);
            setViewYear((y) => y + 1);
        } else {
            setViewMonth((m) => m + 1);
        }
    };

    const handleSelectDate = (date: Date) => {
        if (isDateDisabled(date)) {
            return;
        }
        onChange(formatYmd(date));
        setOpen(false);
    };

    const displayLabel = selectedDate
        ? `${selectedDate.getDate()} ${monthNames[selectedDate.getMonth()]} ${selectedDate.getFullYear()}`
        : null;

    return (
        <div ref={containerRef} className={cn('relative w-full', className)}>
            <button
                id={id}
                type="button"
                disabled={disabled}
                aria-invalid={ariaInvalid}
                aria-expanded={open}
                onClick={() => !disabled && setOpen((prev) => !prev)}
                className={cn(
                    'flex h-10 w-full items-center justify-between gap-2 rounded-md border border-input bg-background px-3 py-2 text-sm transition-colors outline-none',
                    'hover:bg-accent/40 focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-1',
                    'disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50',
                    'aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40',
                    !displayLabel && 'text-muted-foreground',
                    triggerClassName,
                )}
            >
                <span className="flex min-w-0 items-center gap-2 truncate">
                    <CalendarIcon className="size-4 shrink-0 text-muted-foreground" />
                    <span className="truncate">
                        {displayLabel ?? placeholder ?? t('keywords.select_date')}
                    </span>
                </span>

                {canClear && value && !disabled && (
                    <span
                        role="button"
                        tabIndex={-1}
                        aria-label={t('keywords.clear')}
                        onClick={(e) => {
                            e.stopPropagation();
                            onChange('');
                        }}
                        className="rounded-sm p-0.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                    >
                        <X className="size-3.5" />
                    </span>
                )}
            </button>

            {open && (
                <div
                    ref={popoverRef}
                    style={{
                        position: 'fixed',
                        top: `${coords.top}px`,
                        left: `${coords.left}px`,
                        width: '296px',
                    }}
                    className="z-50 rounded-xl border border-border bg-popover p-3 text-popover-foreground shadow-lg animate-in fade-in-0 zoom-in-95"
                >
                    {/* Header: Prev / Month & Year Selects / Next */}
                    <div className="mb-3 flex items-center justify-between gap-1.5">
                        <button
                            type="button"
                            onClick={handlePrevMonth}
                            className="flex size-8 shrink-0 items-center justify-center rounded-md border border-border/60 bg-background text-foreground transition-colors hover:bg-accent"
                        >
                            <ChevronRight className="size-4" />
                        </button>

                        <div className="flex flex-1 items-center gap-1.5">
                            <select
                                value={viewMonth}
                                onChange={(e) => setViewMonth(Number(e.target.value))}
                                className="h-8 flex-1 rounded-md border border-input bg-background px-1.5 text-xs font-medium outline-none focus:border-ring"
                            >
                                {monthNames.map((name, idx) => (
                                    <option key={idx} value={idx}>
                                        {name}
                                    </option>
                                ))}
                            </select>

                            <select
                                value={viewYear}
                                onChange={(e) => setViewYear(Number(e.target.value))}
                                className="h-8 w-20 rounded-md border border-input bg-background px-1.5 font-mono text-xs font-medium outline-none focus:border-ring"
                            >
                                {years.map((y) => (
                                    <option key={y} value={y}>
                                        {y}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <button
                            type="button"
                            onClick={handleNextMonth}
                            className="flex size-8 shrink-0 items-center justify-center rounded-md border border-border/60 bg-background text-foreground transition-colors hover:bg-accent"
                        >
                            <ChevronLeft className="size-4" />
                        </button>
                    </div>

                    {/* Weekday Headers */}
                    <div className="mb-1 grid grid-cols-7 gap-1 text-center">
                        {weekDays.map((day) => (
                            <div
                                key={day}
                                className="py-1 text-[11px] font-semibold text-muted-foreground"
                            >
                                {day}
                            </div>
                        ))}
                    </div>

                    {/* Days Grid */}
                    <div className="grid grid-cols-7 gap-1">
                        {calendarDays.map(({ date, inMonth }, idx) => {
                            const ymd = formatYmd(date);
                            const isSelected = value === ymd;
                            const isToday = formatYmd(today) === ymd;
                            const isDisabledDay = isDateDisabled(date);

                            return (
                                <button
                                    key={idx}
                                    type="button"
                                    disabled={isDisabledDay}
                                    onClick={() => handleSelectDate(date)}
                                    className={cn(
                                        'flex h-8 w-full items-center justify-center rounded-md font-mono text-xs transition-colors',
                                        !inMonth && 'text-muted-foreground/40',
                                        inMonth &&
                                            !isSelected &&
                                            'text-foreground hover:bg-accent',
                                        isToday &&
                                            !isSelected &&
                                            'border border-primary/50 font-bold text-primary',
                                        isSelected &&
                                            'bg-primary font-bold text-primary-foreground shadow-xs hover:bg-primary/90',
                                        isDisabledDay &&
                                            'pointer-events-none opacity-30',
                                    )}
                                >
                                    {date.getDate()}
                                </button>
                            );
                        })}
                    </div>

                    {/* Footer Presets */}
                    <div className="mt-3 flex items-center justify-between gap-2 border-t border-border/60 pt-2.5">
                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                onClick={() => handleSelectDate(today)}
                                disabled={isDateDisabled(today)}
                                className="rounded-md bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary transition-colors hover:bg-primary/20 disabled:opacity-40"
                            >
                                {t('keywords.today')}
                            </button>
                            <button
                                type="button"
                                onClick={() => {
                                    const yesterday = new Date(
                                        today.getFullYear(),
                                        today.getMonth(),
                                        today.getDate() - 1,
                                    );
                                    handleSelectDate(yesterday);
                                }}
                                className="rounded-md bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted/80 hover:text-foreground"
                            >
                                {t('keywords.yesterday')}
                            </button>
                        </div>

                        {canClear && (
                            <button
                                type="button"
                                onClick={() => {
                                    onChange('');
                                    setOpen(false);
                                }}
                                className="rounded-md px-2 py-1 text-xs font-medium text-destructive transition-colors hover:bg-destructive/10"
                            >
                                {t('keywords.clear')}
                            </button>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
