import { Link, router } from '@inertiajs/react';
import { LogOut, Moon, Sun } from 'lucide-react';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { useAppearance } from '@/hooks/use-appearance';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import useTranslation from '@/hooks/use-translation';
import { logout } from '@/routes';
import type { User as UserType } from '@/types';

type Props = {
    user: UserType;
};

export function UserMenuContent({ user }: Props) {
    const { t } = useTranslation();
    const cleanup = useMobileNavigation();
    const { resolvedAppearance, updateAppearance } = useAppearance();

    const handleLogout = () => {
        cleanup();
        router.flushAll();
    };

    return (
        <>
            <DropdownMenuLabel className="p-0 font-normal">
                <div className="flex flex-col gap-1 px-3 py-2.5 text-start">
                    <span className="truncate font-semibold text-foreground">
                        {user.name}
                    </span>
                    <span className="truncate text-xs text-muted-foreground font-normal">
                        {user.email}
                    </span>
                </div>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuGroup>
                <DropdownMenuItem
                    onClick={() =>
                        updateAppearance(
                            resolvedAppearance === 'dark' ? 'light' : 'dark',
                        )
                    }
                    className="cursor-pointer"
                >
                    {resolvedAppearance === 'dark' ? (
                        <Sun className="me-2 size-4 text-foreground" />
                    ) : (
                        <Moon className="me-2 size-4 text-foreground" />
                    )}
                    {resolvedAppearance === 'dark'
                        ? t('keywords.light_mode')
                        : t('keywords.dark_mode')}
                </DropdownMenuItem>
            </DropdownMenuGroup>
            <DropdownMenuSeparator />
            <DropdownMenuItem asChild>
                <Link
                    className="block w-full cursor-pointer text-destructive focus:text-destructive focus:bg-destructive/10"
                    href={logout()}
                    as="button"
                    onClick={handleLogout}
                    data-test="logout-button"
                >
                    <LogOut className="me-2 size-4" />
                    {t('keywords.logout')}
                </Link>
            </DropdownMenuItem>
        </>
    );
}
