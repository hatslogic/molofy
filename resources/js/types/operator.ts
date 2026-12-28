export type OperatorPortalBooking = {
    booking_reference: string;
    guests: number;
    guest: {
        first_name: string | null;
        last_name: string | null;
        email: string | null;
        mobile_number: string | null;
    };
    experience: {
        title: string;
        boat_name: string;
        departure_date: string;
        departure_time: string;
        return_time: string;
    };
    items: Array<{
        id: number;
        name: string;
        quantity: number;
        checked_in_quantity?: number;
    }>;
    checked_in_at: string | null;
};

export type OperatorDepartureListItem = {
    id: number;
    experience_title: string;
    boat_name: string;
    departure_date: string;
    departure_time: string;
    return_time: string;
    status: string;
    bookings_count: number;
    checked_in_count: number;
};

export type OperatorLoginPageProps = {
    scanKey: string;
    companyName: string;
    pinLength: number;
};

export type OperatorQrScanPageProps = {
    scanKey: string;
    companyName: string;
    lookupError?: string | null;
};

export type OperatorBookingPageProps = {
    scanKey: string;
    companyName: string;
    booking: OperatorPortalBooking;
};

export type OperatorExperiencesPageProps = {
    scanKey: string;
    companyName: string;
    date: string;
    departures: OperatorDepartureListItem[];
};
