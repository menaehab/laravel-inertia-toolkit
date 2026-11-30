import { usePage } from '@inertiajs/react';
import { ChevronsUpDown } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { UserInfo } from '@/components/user-info';
import { UserMenuContent } from '@/components/user-menu-content';
import { useIsMobile } from '@/hooks/use-mobile';

export function NavUser() {
    const { auth } = usePage().props;
    const { state } = useSidebar();
    const isMobile = useIsMobile();

    if (!auth.user) {
        return null;
    }

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu modal={false}>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            className="group rounded-xl border border-sidebar-border/50 bg-sidebar-accent/30 p-2.5 text-sidebar-foreground transition-all duration-200 hover:bg-sidebar-accent/60 hover:border-sidebar-border/80 data-[state=open]:bg-sidebar-accent/80 data-[state=open]:border-sidebar-border group-data-[collapsible=icon]:p-0! group-data-[collapsible=icon]:size-9! group-data-[collapsible=icon]:justify-center"
                            data-test="sidebar-menu-button"
                        >
                            <UserInfo user={auth.user} showEmail={true} />
                            <span className="hidden font-bold text-xs uppercase group-data-[collapsible=icon]:inline-block text-sidebar-foreground">
                                {auth.user.name?.charAt(0) || 'U'}
                            </span>
                            <ChevronsUpDown className="ms-auto size-4 text-sidebar-foreground/70 transition-transform group-hover:text-sidebar-foreground group-data-[collapsible=icon]:hidden" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-xl border border-border/80 bg-popover text-popover-foreground shadow-lg"
                        align="end"
                        side={
                            isMobile
                                ? 'bottom'
                                : state === 'collapsed'
                                  ? 'left'
                                  : 'bottom'
                        }
                    >
                        <UserMenuContent user={auth.user} />
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
