import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import React from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

export interface PageHeaderProps {
    title: string;
    description?: string;
    icon?: React.ElementType;
    badgeCount?: number;
    badge?: React.ReactNode;
    addHref?: string;
    addLabel?: string;
    backHref?: string;
    backLabel?: string;
    backIcon?: React.ElementType;
    actions?: React.ReactNode;
    className?: string;
}

export function PageHeader({
    title,
    description,
    icon: Icon,
    badgeCount,
    badge,
    addHref,
    addLabel,
    backHref,
    backLabel,
    backIcon: BackIcon,
    actions,
    className,
}: PageHeaderProps) {
    return (
        <div
            className={cn(
                'flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between',
                className,
            )}
        >
            <div className="space-y-1 min-w-0 flex-1">
                <div className="flex items-start gap-3">
                    {Icon && (
                        <div className="flex size-9 shrink-0 items-center justify-center rounded-md border border-border bg-muted/50 text-foreground mt-0.5">
                            <Icon className="size-4" />
                        </div>
                    )}
                    <div className="min-w-0 flex-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-xl font-semibold tracking-tight text-foreground sm:text-2xl">
                                {title}
                            </h1>
                            {typeof badgeCount === 'number' && (
                                <Badge
                                    variant="secondary"
                                    className="font-medium tabular-nums"
                                >
                                    {badgeCount}
                                </Badge>
                            )}
                            {badge}
                        </div>
                        {description && (
                            <p className="text-sm text-muted-foreground mt-0.5">
                                {description}
                            </p>
                        )}
                    </div>
                </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
                {backHref && backLabel && (
                    <Button variant="outline" asChild size="sm">
                        <Link href={backHref} className="gap-2">
                            {BackIcon && <BackIcon className="size-4" />}
                            <span>{backLabel}</span>
                        </Link>
                    </Button>
                )}

                {addHref && addLabel && (
                    <Button asChild size="sm" className="gap-2">
                        <Link href={addHref}>
                            <Plus className="size-4" />
                            <span>{addLabel}</span>
                        </Link>
                    </Button>
                )}

                {actions}
            </div>
        </div>
    );
}

export default PageHeader;
