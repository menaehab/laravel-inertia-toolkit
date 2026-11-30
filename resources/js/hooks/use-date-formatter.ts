import { useCallback } from 'react';

export interface UseDateFormatterOptions {
    locale?: string;
}

export function useDateFormatter(options: UseDateFormatterOptions = {}) {
    const locale = options.locale ?? 'en-US';

    const formatDate = useCallback(
        (
            dateString?: string | number | Date | null,
            formatOptions: Intl.DateTimeFormatOptions = {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
            },
        ): string => {
            if (!dateString) {
                return '-';
            }
            try {
                const date =
                    dateString instanceof Date
                        ? dateString
                        : new Date(dateString);
                if (isNaN(date.getTime())) {
                    return String(dateString).split('T')[0] || '-';
                }
                return date.toLocaleDateString(locale, formatOptions);
            } catch {
                return String(dateString).split('T')[0] || '-';
            }
        },
        [locale],
    );

    const formatDateTime = useCallback(
        (
            dateString?: string | number | Date | null,
            formatOptions: Intl.DateTimeFormatOptions = {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
            },
        ): string => {
            if (!dateString) {
                return '-';
            }
            try {
                const date =
                    dateString instanceof Date
                        ? dateString
                        : new Date(dateString);
                if (isNaN(date.getTime())) {
                    return String(dateString) || '-';
                }
                return date.toLocaleDateString(locale, formatOptions);
            } catch {
                return String(dateString) || '-';
            }
        },
        [locale],
    );

    return {
        formatDate,
        formatDateTime,
    };
}

export default useDateFormatter;
