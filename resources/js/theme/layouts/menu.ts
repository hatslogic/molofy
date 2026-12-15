import type { MenuItemType } from '@/theme/types';
import { edit as appearanceEdit } from '@/routes/appearance';
import { edit as cancellationSettingsEdit } from '@/routes/cancellation-settings';
import { edit as depositSettingsEdit } from '@/routes/deposit-settings';
import { dashboard } from '@/routes';
import { edit as profileEdit } from '@/routes/profile';
import { edit as securityEdit } from '@/routes/security';
import { index as bookingsIndex } from '@/routes/bookings';
import { index as providersIndex } from '@/routes/providers';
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
        slug: 'users',
        label: 'Users',
        icon: 'group-line',
        url: usersIndex.url(),
        permission: 'Users View',
    },
    {
        slug: 'bookings',
        label: 'Bookings',
        icon: 'calendar-check-line',
        url: bookingsIndex.url(),
        permission: 'Bookings View',
    },
    {
        slug: 'providers',
        label: 'Providers',
        icon: 'ship-line',
        url: providersIndex.url(),
        permission: 'Providers View',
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
