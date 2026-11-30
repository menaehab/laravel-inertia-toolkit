import { useEffect, useState } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useAppearance } from '@/hooks/use-appearance';
import useTranslation from '@/hooks/use-translation';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types/navigation';
import { Moon, Sun } from 'lucide-react';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { t } = useTranslation();
    const [mounted, setMounted] = useState(false);
    const { resolvedAppearance, updateAppearance } = useAppearance();

    useEffect(() => {
        setMounted(true);
    }, []);

    const isDark = mounted ? resolvedAppearance === 'dark' : false;

    return (
        <header className="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between border-b border-border/70 bg-background/85 px-4 sm:px-6 backdrop-blur-md transition-all duration-200 group-has-data-[collapsible=icon]/sidebar-wrapper:h-14">
            <div className="flex items-center gap-2 sm:gap-3">
                <SidebarTrigger className="-ms-1 size-8 rounded-lg text-muted-foreground hover:text-foreground hover:bg-accent/80 transition-colors" />
                <div className="hidden sm:block h-4 w-px bg-border/60" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            <div className="flex items-center gap-2">
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-8.5 cursor-pointer rounded-lg border border-border/40 text-muted-foreground hover:text-foreground hover:bg-accent/80 transition-all shadow-2xs"
                    onClick={() =>
                        updateAppearance(
                            resolvedAppearance === 'dark' ? 'light' : 'dark',
                        )
                    }
                    title={isDark ? t('keywords.light_mode') : t('keywords.dark_mode')}
                    suppressHydrationWarning
                >
                    {isDark ? (
                        <Sun className="size-4 text-amber-500 transition-transform duration-200 hover:rotate-45" />
                    ) : (
                        <Moon className="size-4 text-primary transition-transform duration-200 hover:-rotate-12" />
                    )}
                    <span className="sr-only">{t('keywords.toggle_theme')}</span>
                </Button>
            </div>
        </header>
    );
}
