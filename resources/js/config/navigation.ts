import { Settings, Users } from 'lucide-react';
import type { NavGroup } from '@/types/navigation';

type Translator = (key: string) => string;

export function getAppNavGroups(t: Translator): NavGroup[] {
    return [
        {
            title: t('keywords.management'),
            items: [
                {
                    title: t('keywords.users'),
                    href: '/users',
                    icon: Users,
                    permission: 'view_users',
                },
                {
                    title: t('keywords.settings'),
                    href: '/settings',
                    icon: Settings,
                    permission: 'view_settings',
                },
            ],
        },
    ];
}
