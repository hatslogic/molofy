import type { MenuItemType } from '@/theme/types';
import { edit as bookingLockSettingsEdit } from '@/routes/booking-lock-settings';
import { edit as cancellationSettingsEdit } from '@/routes/cancellation-settings';
import { index as departuresIndex } from '@/routes/departures';
import { edit as depositSettingsEdit } from '@/routes/deposit-settings';
import { dashboard } from '@/routes';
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
        slug: 'operator-experiences',
        label: 'Experiences List',
        icon: 'ship-line',
        permission: 'Operator Portal Access',
    },
    {
        slug: 'departures',
        label: 'Departures & Availability',
        icon: 'calendar-event-line',
        url: departuresIndex.url(),
        permission: 'Departures View',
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
        permission: 'Settings View',
    },
    {
        slug: 'deposit-settings',
        label: 'Deposit Settings',
        icon: 'money-euro-circle-line',
        url: depositSettingsEdit.url(),
        permission: 'Settings View',
    },
    {
        slug: 'cancellation-settings',
        label: 'Cancellation Settings',
        icon: 'calendar-close-line',
        url: cancellationSettingsEdit.url(),
        permission: 'Settings View',
    },
    {
        slug: 'booking-lock-settings',
        label: 'Booking Lock Settings',
        icon: 'lock-line',
        url: bookingLockSettingsEdit.url(),
        permission: 'Settings View',
    },
];
