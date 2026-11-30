import { Head } from '@inertiajs/react';
import { Activity, Layers, ShieldCheck, Users } from 'lucide-react';
import { PageHeader } from '@/components/page-header';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import useTranslation from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types/navigation';

interface DashboardStats {
    users_count?: number;
    active_records?: number;
    recent_logs?: number;
}

interface DashboardProps {
    stats?: DashboardStats;
}

export default function Dashboard({ stats = {} }: DashboardProps) {
    const { t } = useTranslation();

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: t('keywords.dashboard'),
            href: '/dashboard',
        },
    ];

    const kpis = [
        {
            title: t('keywords.total_users'),
            value: stats.users_count ?? 0,
            icon: Users,
        },
        {
            title: t('keywords.active_records'),
            value: stats.active_records ?? 0,
            icon: Layers,
        },
        {
            title: t('keywords.recent_activity'),
            value: stats.recent_logs ?? 0,
            icon: Activity,
        },
        {
            title: t('keywords.system_status'),
            value: t('keywords.operational'),
            icon: ShieldCheck,
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={t('keywords.dashboard')} />

            <div className="space-y-6">
                <PageHeader
                    title={t('keywords.dashboard')}
                    description={t('keywords.welcome_back')}
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {kpis.map((item) => (
                        <Card key={item.title} className="border-border/70">
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-sm font-medium text-muted-foreground">
                                    {item.title}
                                </CardTitle>
                                <item.icon className="size-4 text-primary" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold tracking-tight">
                                    {item.value}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
