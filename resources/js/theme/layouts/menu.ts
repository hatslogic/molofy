import type { MenuItemType } from '@/theme/types';
import { edit as appearanceEdit } from '@/routes/appearance';
import { edit as bookingLockSettingsEdit } from '@/routes/booking-lock-settings';
import { edit as cancellationSettingsEdit } from '@/routes/cancellation-settings';
import { edit as depositSettingsEdit } from '@/routes/deposit-settings';
import { dashboard } from '@/routes';
import { edit as profileEdit } from '@/routes/profile';
import { edit as securityEdit } from '@/routes/security';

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
        slug: 'booking-lock-settings',
        label: 'Booking Lock Settings',
        icon: 'lock-line',
        url: bookingLockSettingsEdit.url(),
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