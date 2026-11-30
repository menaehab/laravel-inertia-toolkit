import { Link } from '@inertiajs/react';
import { LayoutGrid } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { getAppNavGroups } from '@/config/navigation';
import useTranslation from '@/hooks/use-translation';
import type { NavGroup } from '@/types/navigation';

export function AppSidebar() {
    const { t, locale } = useTranslation();

    const navGroups: NavGroup[] = [
        {
            title: t('keywords.overview'),
            items: [
                {
                    title: t('keywords.dashboard'),
                    href: '/dashboard',
                    icon: LayoutGrid,
                },
            ],
        },
        ...getAppNavGroups(t),
    ];

    return (
        <Sidebar
            side={locale === 'ar' ? 'right' : 'left'}
            collapsible="icon"
            variant="inset"
            className="border-s border-sidebar-border/60"
        >
            <SidebarHeader className="border-b border-sidebar-border/50 p-3 transition-all group-data-[collapsible=icon]:p-1.5">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="rounded-xl transition-all hover:bg-sidebar-accent/60 group-data-[collapsible=icon]:size-9! group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0!"
                        >
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="py-2.5">
                <NavMain groups={navGroups} />
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border/50 p-2.5 transition-all group-data-[collapsible=icon]:p-1.5">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
