import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import useTranslation from '@/hooks/use-translation';

export default function AppLogo() {
    const { name } = usePage().props;
    const { t } = useTranslation();

    return (
        <>
            <AppLogoIcon className="size-8 shrink-0 object-contain transition-transform duration-200 group-hover:scale-105 group-data-[collapsible=icon]:size-7" />
            <div className="ms-2.5 grid flex-1 text-start text-sm group-data-[collapsible=icon]:hidden">
                <span className="truncate leading-tight font-bold text-sidebar-foreground tracking-tight">
                    {name}
                </span>
            </div>
        </>
    );
}
