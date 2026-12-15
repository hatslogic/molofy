export type CalendarEventColor =
    | 'primary'
    | 'secondary'
    | 'success'
    | 'info'
    | 'warning'
    | 'danger'
    | 'dark';

/**
 * Dhonu calendar event class names, one per theme colour.
 */
export const calendarEventClassNames: Record<CalendarEventColor, string> = {
    primary:
        'bg-primary-subtle text-primary border-primary border-start border-3',
    secondary:
        'bg-secondary-subtle text-secondary border-secondary border-start border-3',
    success:
        'bg-success-subtle text-success border-success border-start border-3',
    info: 'bg-info-subtle text-info border-info border-start border-3',
    warning:
        'bg-warning-subtle text-warning border-warning border-start border-3',
    danger: 'bg-danger-subtle text-danger border-danger border-start border-3',
    dark: 'bg-dark-subtle text-dark border-dark border-start border-3',
};
