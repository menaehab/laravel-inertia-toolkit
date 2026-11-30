import type { InertiaLinkProps } from '@inertiajs/react';
import { Link, usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { useMemo } from 'react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { toUrl } from '@/lib/utils';
import type { NavGroup, NavItem } from '@/types/navigation';

export function NavMain({
    items,
    groups,
}: {
    items?: NavItem[];
    groups?: NavGroup[];
}) {
    const page = usePage();
    const { auth } = page.props;
    const userPermissions = (auth?.permissions as string[]) || [];

    const currentUrlPath = useMemo(() => {
        try {
            return new URL(
                page.url,
                typeof window !== 'undefined'
                    ? window.location.origin
                    : 'http://localhost',
            ).pathname;
        } catch {
            return page.url.split('?')[0].split('#')[0];
        }
    }, [page.url]);

    const normalizePath = (href?: NonNullable<InertiaLinkProps['href']>): string => {
        if (!href) {
            return '';
        }
        const raw = toUrl(href);
        if (!raw.startsWith('http')) {
            return raw.split('?')[0].split('#')[0];
        }
        try {
            return new URL(raw).pathname;
        } catch {
            return raw;
        }
    };

    const isAuthorized = (permission?: string, permissions?: string[]) => {
        if (!permission && (!permissions || permissions.length === 0)) {
            return true;
        }
        if (permission && userPermissions.includes(permission)) {
            return true;
        }
        if (
            permissions &&
            permissions.some((p) => userPermissions.includes(p))
        ) {
            return true;
        }
        return false;
    };

    const filterItem = (item: NavItem): NavItem | null => {
        if (item.items && item.items.length > 0) {
            const filteredSubItems = item.items.filter((sub) =>
                isAuthorized(sub.permission, sub.permissions),
            );
            if (filteredSubItems.length === 0) {
                return null;
            }
            return { ...item, items: filteredSubItems };
        }

        if (isAuthorized(item.permission, item.permissions)) {
            return item;
        }

        return null;
    };

    const navGroups: NavGroup[] = groups ?? (items ? [{ title: '', items }] : []);

    // Resolve the single best matching path among all visible navigation items
    const bestMatchingPath = useMemo(() => {
        const allPaths: string[] = [];
        const collect = (itemList: NavItem[]) => {
            for (const item of itemList) {
                if (item.href) {
                    allPaths.push(normalizePath(item.href));
                }
                if (item.items && item.items.length > 0) {
                    collect(item.items);
                }
            }
        };

        for (const group of navGroups) {
            collect(group.items);
        }

        const matching = allPaths.filter((path) => {
            if (!path) {
                return false;
            }
            if (path === '/') {
                return currentUrlPath === '/';
            }
            return (
                currentUrlPath === path ||
                currentUrlPath.startsWith(path.endsWith('/') ? path : `${path}/`)
            );
        });

        if (matching.length === 0) {
            return null;
        }

        // Longest matching path is the most specific (e.g. /hospitals/statistics beats /hospitals)
        return matching.sort((a, b) => b.length - a.length)[0];
    }, [navGroups, currentUrlPath]);

    const isItemActive = (href?: NonNullable<InertiaLinkProps['href']>): boolean => {
        if (!href || !bestMatchingPath) {
            return false;
        }
        return normalizePath(href) === bestMatchingPath;
    };

    return (
        <div className="flex flex-col gap-2.5 px-2 group-data-[collapsible=icon]:gap-2 group-data-[collapsible=icon]:px-0">
            {navGroups.map((group) => {
                const visibleItems = group.items
                    .map(filterItem)
                    .filter((item): item is NavItem => item !== null);

                if (visibleItems.length === 0) {
                    return null;
                }

                if (!group.title) {
                    return (
                        <div
                            key="default-group"
                            className="rounded-xl border border-sidebar-border/40 bg-sidebar-accent/15 p-2 shadow-2xs transition-all duration-200 group-data-[collapsible=icon]:border-0 group-data-[collapsible=icon]:bg-transparent group-data-[collapsible=icon]:p-0 group-data-[collapsible=icon]:shadow-none"
                        >
                            <SidebarMenu className="gap-1.5 group-data-[collapsible=icon]:gap-1">
                                {visibleItems.map((item) => (
                                    <SidebarMenuItem key={item.title}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={
                                                item.href
                                                    ? isItemActive(item.href)
                                                    : false
                                            }
                                            tooltip={{ children: item.title }}
                                        >
                                            {item.href ? (
                                                <Link href={item.href} prefetch>
                                                    {item.icon && <item.icon />}
                                                    <span>{item.title}</span>
                                                </Link>
                                            ) : (
                                                <div>
                                                    {item.icon && <item.icon />}
                                                    <span>{item.title}</span>
                                                </div>
                                            )}
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                ))}
                            </SidebarMenu>
                        </div>
                    );
                }

                return (
                    <Collapsible
                        key={group.title}
                        defaultOpen={group.defaultOpen ?? true}
                        className="group/collapsible rounded-xl border border-sidebar-border/40 bg-sidebar-accent/15 p-2 shadow-2xs transition-all duration-200 hover:border-sidebar-border/70 hover:bg-sidebar-accent/25 group-data-[collapsible=icon]:border-0 group-data-[collapsible=icon]:bg-transparent group-data-[collapsible=icon]:p-0 group-data-[collapsible=icon]:shadow-none"
                    >
                        <SidebarGroup className="p-0 group-data-[collapsible=icon]:p-0">
                            <CollapsibleTrigger asChild>
                                <SidebarGroupLabel className="flex w-full cursor-pointer items-center justify-between rounded-lg bg-sidebar-accent/50 border border-sidebar-border/40 px-3 py-2 text-xs font-bold tracking-wide text-sidebar-foreground transition-all duration-200 hover:bg-sidebar-accent/80 hover:border-sidebar-border select-none shadow-2xs group-data-[collapsible=icon]:hidden">
                                    <div className="flex items-center gap-2">
                                        <span className="font-bold text-sidebar-foreground tracking-wide text-xs">{group.title}</span>
                                    </div>
                                    <ChevronDown className="size-3.5 text-sidebar-foreground/80 transition-transform duration-200 group-data-[state=closed]/collapsible:-rotate-90 rtl:group-data-[state=closed]/collapsible:rotate-90" />
                                </SidebarGroupLabel>
                            </CollapsibleTrigger>
                            <CollapsibleContent className="data-[state=closed]:animate-collapsible-up data-[state=open]:animate-collapsible-down group-data-[collapsible=icon]:!block group-data-[collapsible=icon]:!h-auto group-data-[collapsible=icon]:overflow-visible">
                                <SidebarMenu className="gap-1 pt-2 group-data-[collapsible=icon]:pt-0 group-data-[collapsible=icon]:gap-1">
                                    {visibleItems.map((item) => {
                                        if (item.items && item.items.length > 0) {
                                            const isChildActive = item.items.some((sub) =>
                                                isItemActive(sub.href),
                                            );
                                            return (
                                                <Collapsible
                                                    key={item.title}
                                                    defaultOpen={isChildActive}
                                                    className="group/sub-collapsible"
                                                >
                                                    <SidebarMenuItem>
                                                        <CollapsibleTrigger asChild>
                                                            <SidebarMenuButton
                                                                tooltip={{ children: item.title }}
                                                                className="justify-between"
                                                            >
                                                                <div className="flex items-center gap-3">
                                                                    {item.icon && <item.icon />}
                                                                    <span>{item.title}</span>
                                                                </div>
                                                                <ChevronDown className="size-3.5 transition-transform duration-200 group-data-[state=closed]/sub-collapsible:-rotate-90 rtl:group-data-[state=closed]/sub-collapsible:rotate-90 group-data-[collapsible=icon]:hidden" />
                                                            </SidebarMenuButton>
                                                        </CollapsibleTrigger>
                                                        <CollapsibleContent>
                                                            <SidebarMenuSub className="my-1 ms-3 border-s border-sidebar-border/40 ps-2 space-y-0.5 group-data-[collapsible=icon]:hidden">
                                                                {item.items.map((subItem) => (
                                                                    <SidebarMenuSubItem key={subItem.title}>
                                                                        <SidebarMenuSubButton
                                                                            asChild
                                                                            isActive={isItemActive(subItem.href)}
                                                                            className="rounded-lg transition-colors text-sidebar-foreground/90 hover:text-sidebar-accent-foreground hover:bg-sidebar-accent data-[active=true]:bg-sidebar-primary data-[active=true]:text-sidebar-primary-foreground data-[active=true]:font-medium text-xs"
                                                                        >
                                                                            <Link href={subItem.href} prefetch>
                                                                                <span>{subItem.title}</span>
                                                                            </Link>
                                                                        </SidebarMenuSubButton>
                                                                    </SidebarMenuSubItem>
                                                                ))}
                                                            </SidebarMenuSub>
                                                        </CollapsibleContent>
                                                    </SidebarMenuItem>
                                                </Collapsible>
                                            );
                                        }

                                        return (
                                            <SidebarMenuItem key={item.title}>
                                                <SidebarMenuButton
                                                    asChild
                                                    isActive={
                                                        item.href
                                                            ? isItemActive(item.href)
                                                            : false
                                                    }
                                                    tooltip={{ children: item.title }}
                                                >
                                                    {item.href ? (
                                                        <Link href={item.href} prefetch>
                                                            {item.icon && <item.icon />}
                                                            <span>{item.title}</span>
                                                        </Link>
                                                    ) : (
                                                        <div>
                                                            {item.icon && <item.icon />}
                                                            <span>{item.title}</span>
                                                        </div>
                                                    )}
                                                </SidebarMenuButton>
                                            </SidebarMenuItem>
                                        );
                                    })}
                                </SidebarMenu>
                            </CollapsibleContent>
                        </SidebarGroup>
                    </Collapsible>
                );
            })}
        </div>
    );
}
