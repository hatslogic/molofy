import type {
    BookingFilterOption,
    BookingListItem,
    BookingPaginator,
} from '@/types/booking';

export type DashboardBookingItem = BookingListItem & {
    refund_amount: number;
    status: string;
};

export type DashboardBookingPaginator = Omit<BookingPaginator, 'data'> & {
    data: DashboardBookingItem[];
};

export type DashboardOverview = {
    bookings: number;
    total_value: number;
    deposits: number;
    refunds: number;
    refunded: number;
    outstanding: number;
    cancelled: number;
    currency: string;
};

export type DashboardOperator = {
    id: number;
    name: string;
    bookings: number;
    deposits: number;
};

export type DashboardFilterOptions = {
    providers: BookingFilterOption[];
    departure_from: string;
    departure_to: string;
};

export type DashboardFilters = {
    departure_from: string;
    departure_to: string;
    provider: string;
};

export type DashboardSort =
    | 'standard'
    | 'fewest_bookings'
    | 'most_bookings'
    | 'most_cancellations';

export type DashboardPageProps = {
    filterOptions?: DashboardFilterOptions;
    overview?: DashboardOverview;
    operators?: DashboardOperator[];
    bookings?: DashboardBookingPaginator;
};

export type DashboardOverviewProps = {
    readonly filterOptions: DashboardFilterOptions;
    readonly overview?: DashboardOverview;
    readonly operators?: DashboardOperator[];
    readonly bookings?: DashboardBookingPaginator;
};

export type DashboardFiltersProps = {
    readonly providers: BookingFilterOption[];
    readonly errors: Record<string, string>;
    readonly loading: boolean;
};

export type DashboardFiltersEmits = {
    apply: [];
};

export type DashboardStatsProps = {
    readonly overview?: DashboardOverview;
};

export type DashboardOperatorsProps = {
    readonly operators?: DashboardOperator[];
    readonly currency: string;
    readonly exporting: boolean;
    readonly canExport: boolean;
};

export type DashboardOperatorsEmits = {
    select: [id: number];
    export: [];
};

export type DashboardBookingTableProps = {
    readonly bookings?: DashboardBookingPaginator;
    readonly loading: boolean;
};

export type DashboardBookingTableEmits = {
    'page-change': [page: number];
};
