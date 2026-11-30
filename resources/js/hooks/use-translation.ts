import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

type Replacements = Record<string, string | number>;

export function useTranslation() {
    const { props } = usePage();
    const translations = (props.translations as Record<string, any>) || {};
    const locale = (props.locale as string) || 'ar';

    const t = useCallback(
        (key: string, replacements?: Replacements): string => {
            const keys = key.split('.');
            let value: any = translations;

            for (const segment of keys) {
                if (value && typeof value === 'object' && segment in value) {
                    value = value[segment];
                } else {
                    value = undefined;
                    break;
                }
            }

            let result =
                typeof value === 'string'
                    ? value
                    : (translations[key] as string) || key;

            if (replacements && typeof result === 'string') {
                const sortedEntries = Object.entries(replacements).sort(
                    ([a], [b]) => b.length - a.length,
                );

                sortedEntries.forEach(([placeholder, val]) => {
                    result = result
                        .replace(
                            new RegExp(`:${placeholder}\\b`, 'g'),
                            String(val),
                        )
                        .replace(
                            new RegExp(`{${placeholder}}`, 'g'),
                            String(val),
                        );
                });
            }

            return result;
        },
        [translations],
    );

    return { t, locale, translations };
}

export default useTranslation;
