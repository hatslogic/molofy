export type BookingStatus =
    | 'pending_payment'
    | 'confirmed'
    | 'partially_cancelled'
    | 'cancelled'
    | 'expired'
    | 'payment_unresolved';

export type BookingPaymentStatus =
    | 'paid'
    | 'pending'
    | 'failed'
    | 'refunded'
    | 'partially_refunded'
    | 'refund_pending'
    | 'examination_required';

export type BookingEntryStatus = 'checked_in' | 'not_checked_in' | 'none';

export type BookingListItem = {
    id: number;
    booking_reference: string;
    booking_status: BookingStatus;
    payment_status: BookingPaymentStatus;
    entry_status: BookingEntryStatus;
    needs_attention: boolean;
    experience_title: string;
    guest_name: string | null;
    guest_email: string | null;
    departure_date: string;
    departure_time: string;
    provider_name: string;
    guests: number;
    currency: string;
    total_amount: number;
    deposit_paid: number;
    balance_due: number | null;
};

export type BookingPaginator = {
    data: BookingListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export type BookingStats = {
    total: number;
    confirmed: number;
    cancelled: number;
    checked_in: number;
    unresolved: number;
};

export type BookingFilterOption = { value: string; label: string };

export type BookingFilterOptions = {
    experiences: BookingFilterOption[];
    providers: BookingFilterOption[];
};

export type BookingIndexPageProps = {
    bookings?: BookingPaginator;
    stats?: BookingStats;
    filterOptions: BookingFilterOptions;
};

export type BookingGuest = {
    first_name: string | null;
    last_name: string | null;
    email: string | null;
    mobile_number: string | null;
};

export type BookingDetailItem = {
    id: number;
    name: string;
    quantity: number;
    cancelled_quantity: number;
    unit_price: number;
    line_total: number;
    deposit_allocated: number;
};

export type BookingNote = {
    id: number;
    note: string;
    author: string;
    created_at: string | null;
};

export type BookingTimelineEvent = {
    type:
        | 'booking_created'
        | 'payment'
        | 'payment_failed'
        | 'refund'
        | 'email'
        | 'check_in'
        | 'check_in_cancelled'
        | 'move'
        | 'cancellation';
    occurred_at: string | null;
    data: Record<string, string | number | null>;
};

export type BookingMoveOption = {
    id: number;
    departure_date: string;
    departure_time: string;
    return_time: string;
    free_seats: number;
};

export type BookingDetail = {
    id: number;
    booking_reference: string;
    booking_status: BookingStatus;
    payment_status: BookingPaymentStatus;
    entry_status: BookingEntryStatus;
    currency: string;
    locale: string;
    special_requests: string | null;
    allergies: string | null;
    created_at: string | null;
    free_cancel_until: string;
    within_free_period: boolean;
    deposit_rule_type: string;
    deposit_percentage: number | null;
    deposit_amount: number;
    has_partial_cancellation: boolean;
    guest: BookingGuest;
    experience: {
        title: string;
        boat_name: string;
        boat_type: string;
        provider_name: string;
        departure_date: string;
        departure_time: string;
        return_time: string;
        guests: number;
        items: BookingDetailItem[];
    };
    payment: {
        total_amount: number;
        deposit_paid: number;
        balance_due: number | null;
        external_reference: string | null;
    };
    boarding: {
        checked_in_at: string | null;
        scan_method: string | null;
        has_ticket: boolean;
    };
    notes: BookingNote[];
    abilities: {
        can_move: boolean;
        can_resend: boolean;
        can_cancel_check_in: boolean;
        can_cancel: boolean;
    };
    timeline: BookingTimelineEvent[];
    move_options: BookingMoveOption[];
};

export type BookingShowPageProps = {
    booking: BookingDetail;
};

export type BookingViewItem = BookingDetailItem & {
    remaining: number;
};

export type BookingView = {
    id: number;
    reference: string;
    currency: string;
    within_free_period: boolean;
    deposit_percentage: number | null;
    has_partial_cancellation: boolean;
    guest: {
        firstName: string;
        lastName: string;
        email: string;
        phone: string;
    };
    experience: {
        name: string;
        operator: string;
        departure: string;
        departureDate: string;
        departureTime: string;
        adultPrice: number;
        childPrice: number;
        ticketCount: number;
        items: BookingViewItem[];
    };
    payment: {
        total: number;
        deposit: number;
        balance: number;
        status: string;
    };
    boarding: {
        status: string;
        checkedInAt: string | null;
        ticketStatus: string;
    };
    passengers: {
        adults: number;
        children: number;
    };
    notes: BookingNote[];
    abilities: BookingDetail['abilities'];
    timeline: BookingTimelineEvent[];
    move_options: BookingMoveOption[];
};

export type BookingStatusBadgeProps = {
    readonly status: string;
};

export type BookingStatKey =
    | 'total'
    | 'confirmed'
    | 'cancelled'
    | 'checked_in'
    | 'unresolved';

export type BookingStatsProps = {
    readonly stats?: BookingStats;
    readonly activeKey: BookingStatKey | null;
};

export type BookingStatsEmits = {
    select: [key: BookingStatKey];
};
