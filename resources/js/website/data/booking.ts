export type BookingStep = {
    label: string;
    key: 'boats' | 'date' | 'visitor' | 'summary';
};

export const bookingSteps: BookingStep[] = [
    { label: 'Choose Boat', key: 'boats' },
    { label: 'Date & Guests', key: 'date' },
    { label: 'Your Details', key: 'visitor' },
    { label: 'Review & Confirm', key: 'summary' },
];

export const referralOptions = [
    'Google search',
    'Instagram',
    'Facebook',
    'TikTok',
    'Friends or family',
    'Hotel or holiday rental',
    'Travel blog or magazine',
    'I have booked with MOLOFY before',
    'Other',
];

export const countryOptions = [
    'Germany',
    'Austria',
    'Switzerland',
    'Italy',
    'France',
    'Spain',
    'Netherlands',
    'Belgium',
    'Luxembourg',
    'United Kingdom',
    'Ireland',
    'Denmark',
    'Sweden',
    'Norway',
    'Poland',
    'Czech Republic',
    'Portugal',
    'United States',
    'Canada',
    'Australia',
    'Other',
];
