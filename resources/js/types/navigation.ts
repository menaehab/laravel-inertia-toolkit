import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavSubItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    permission?: string;
    permissions?: string[];
};

export type NavItem = {
    title: string;
    href?: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    permissions?: string[];
    permission?: string;
    items?: NavSubItem[];
};

export type NavGroup = {
    title: string;
    items: NavItem[];
    defaultOpen?: boolean;
};
