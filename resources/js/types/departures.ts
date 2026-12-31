export type DepartureStatus = 'available' | 'limited' | 'sold_out' | 'closed';

export type DepartureView = 'calendar' | 'list';

export type DepartureBoat = {
    id: number;
    name: string;
    subtitle: string;
};

export type DepartureExperience = {
    id: number;
    title: string;
};

export type DepartureListItem = {
    id: number;
    date: string;
    experience_title: string;
    experience_type: string;
    operator: string;
    start_time: string;
    end_time: string;
    boat_name: string;
    seat_limit: number;
    booked: number;
    held: number;
    checked_in: number;
    remaining: number;
    status: DepartureStatus;
};

export type DepartureFilters = {
    boat: number | null;
    experience: number | null;
    month: string;
    view: DepartureView;
    search: string;
    page: number;
};

export type DeparturePaginator<T> = {
    data: T[];
    current_page: number;
    per_page: number;
    total: number;
};

export type DepartureIndexPageProps = {
    boats: DepartureBoat[];
    experiences: DepartureExperience[];
    departures: DepartureDetail[];
    list: DeparturePaginator<DepartureListItem> | null;
    filters: DepartureFilters;
};

export type DepartureBoatSelectorProps = {
    readonly boats: readonly DepartureBoat[];
    readonly selectedBoatId: number | null;
};

export type DepartureBoatSelectorEmits = {
    select: [boatId: number];
};

export type DepartureToolbarProps = {
    readonly view: DepartureView;
    readonly experiences: readonly DepartureExperience[];
    readonly selectedExperienceId: number | null;
};

export type DepartureToolbarEmits = {
    'update:view': [view: DepartureView];
    'update:experience': [experienceId: number | null];
};

export type DepartureDayModalProps = {
    readonly departure: DepartureDetail | null;
};

export type DepartureListTableProps = {
    readonly list: DeparturePaginator<DepartureListItem>;
    readonly boatName: string;
    readonly search: string;
};

export type DepartureSearchEmits = {
    'update:search': [search: string];
    'page-change': [page: number];
};

export type DepartureDetail = DepartureListItem & {
    boat_id: number;
    experience_id: number;
    boat_capacity: number;
    can_adjust: boolean;
    can_reopen: boolean;
    can_cancel_bookings: boolean;
    date_reached: boolean;
    closure_reason: string | null;
};

export type DepartureBookingStatus =
    | 'pending_payment'
    | 'confirmed'
    | 'partially_cancelled'
    | 'cancelled'
    | 'expired'
    | 'payment_unresolved'
    | 'refunded'
    | 'refund_pending';

export type DepartureBooking = {
    id: number;
    booking_reference: string;
    guest_name: string;
    guests: number;
    total_amount: string;
    deposit_amount: string;
    refund_amount: string | null;
    currency: string;
    status: DepartureBookingStatus;
};

export type DepartureBookingFilters = Pick<DepartureFilters, 'search' | 'page'>;

export type DepartureShowPageProps = {
    departure: DepartureDetail;
    bookings: DeparturePaginator<DepartureBooking>;
    filters: DepartureBookingFilters;
};

export type DepartureStatsProps = {
    readonly departure: DepartureDetail;
};

export type DepartureSummaryProps = {
    readonly departure: DepartureDetail;
};

export type DepartureBookingTableProps = {
    readonly departure: DepartureDetail;
    readonly bookings: DeparturePaginator<DepartureBooking>;
    readonly search: string;
};

export type DepartureActionPanel = 'adjust' | 'close' | 'reopen';

export type DepartureActionsProps = {
    readonly departure: DepartureDetail;
    readonly only?: DepartureActionPanel;
};

export type DepartureActionsEmits = {
    dismiss: [];
};

export type DepartureActionItemProps = {
    readonly title: string;
    readonly icon: string;
    readonly variant: 'warning' | 'danger';
    readonly submitLabel: string;
    readonly processing: boolean;
    readonly disabled?: boolean;
    readonly plain?: boolean;
};

export type DepartureActionItemEmits = {
    submit: [];
    cancel: [];
};
