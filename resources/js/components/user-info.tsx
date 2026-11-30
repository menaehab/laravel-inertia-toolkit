import type { User } from '@/types';
import { cn } from '@/lib/utils';

export function UserInfo({
    user,
    showEmail = false,
    className,
}: {
    user: User;
    showEmail?: boolean;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'grid flex-1 text-start text-sm leading-tight group-data-[collapsible=icon]:hidden',
                className,
            )}
        >
            <span className="truncate font-bold text-sidebar-foreground">
                {user.name}
            </span>
            {showEmail && (
                <span className="truncate text-xs text-sidebar-foreground/80 font-medium">
                    {user.email}
                </span>
            )}
        </div>
    );
}
