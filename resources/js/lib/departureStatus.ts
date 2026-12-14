import { calendarEventClassNames } from '@/theme/views/admin/apps/calendar/components/data';
import type { DepartureStatus } from '@/types/departures';

export type DepartureStatusMeta = {
    /** Translation key for the status label. */
    label: string;
    /** Bootstrap theme colour used for dots and badges. */
    variant: 'success' | 'warning' | 'danger' | 'secondary';
    /** Dhonu calendar event classes for the calendar bar of this status. */
    barClasses: string;
};

/**
 * Display metadata for each departure status, in legend order.
 */
export const departureStatusMeta: Record<DepartureStatus, DepartureStatusMeta> =
    {
        available: {
            label: 'Available',
            variant: 'success',
            barClasses: calendarEventClassNames.success,
        },
        limited: {
            label: 'Limited spaces',
            variant: 'warning',
            barClasses: calendarEventClassNames.warning,
        },
        sold_out: {
            label: 'Sold out',
            variant: 'danger',
            barClasses: calendarEventClassNames.danger,
        },
        closed: {
            label: 'Closed',
            variant: 'secondary',
            // Grey bar as in the design; the legend dot keeps the secondary colour.
            barClasses: calendarEventClassNames.dark,
        },
    };

export const departureStatuses = Object.keys(
    departureStatusMeta,
) as DepartureStatus[];
