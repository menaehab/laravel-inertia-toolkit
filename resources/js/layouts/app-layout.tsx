import { useFlashToast } from '@/hooks/use-flash-toast';
import useTranslation from '@/hooks/use-translation';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { BreadcrumbItem } from '@/types/navigation';

export default function AppLayout({
    breadcrumbs = [],
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    useFlashToast();
    const { locale } = useTranslation();

    return (
        <div dir={locale === 'ar' ? 'rtl' : 'ltr'} className="min-h-screen bg-background text-foreground">
            <AppLayoutTemplate breadcrumbs={breadcrumbs}>
                {children}
            </AppLayoutTemplate>
        </div>
    );
}
