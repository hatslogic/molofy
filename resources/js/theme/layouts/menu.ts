import type { MenuItemType } from '@/theme/types';
import { edit as appearanceEdit } from '@/routes/appearance';
import { edit as cancellationSettingsEdit } from '@/routes/cancellation-settings';
import { index as departuresIndex } from '@/routes/departures';
import { edit as depositSettingsEdit } from '@/routes/deposit-settings';
import { dashboard } from '@/routes';
import { edit as profileEdit } from '@/routes/profile';
import { edit as securityEdit } from '@/routes/security';
import { index as usersIndex } from '@/routes/users';

export const menuItems: MenuItemType[] = [
    {
        slug: 'main',
        label: 'Main',
        isTitle: true,
    },
    {
        slug: 'dashboard',
        label: 'Dashboard',
        icon: 'dashboard-line',
        url: dashboard.url(),
    },
    {
        slug: 'departures',
        label: 'Departures & Availability',
        icon: 'calendar-event-line',
        url: departuresIndex.url(),
    },
    {
        slug: 'users',
        label: 'Users',
        icon: 'group-line',
        url: usersIndex.url(),
        permission: 'Users View',
    },
    {
        slug: 'settings-title',
        label: 'Settings',
        isTitle: true,
    },
    {
        slug: 'deposit-settings',
        label: 'Deposit Settings',
        icon: 'money-euro-circle-line',
        url: depositSettingsEdit.url(),
    },
    {
        slug: 'cancellation-settings',
        label: 'Cancellation Settings',
        icon: 'calendar-close-line',
        url: cancellationSettingsEdit.url(),
    },
    {
        slug: 'profile',
        label: 'Profile',
        icon: 'user-line',
        url: profileEdit.url(),
    },
    {
        slug: 'security',
        label: 'Security',
        icon: 'shield-keyhole-line',
        url: securityEdit.url(),
    },
    {
        slug: 'appearance',
        label: 'Appearance',
        icon: 'palette-line',
        url: appearanceEdit.url(),
    },
];
