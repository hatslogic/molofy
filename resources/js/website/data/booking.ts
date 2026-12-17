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

/** Placeholder visitor shown on the summary shell until forms are wired. */
export const demoVisitor = {
    firstName: 'Alex',
    lastName: 'Example',
    email: 'alex@example.com',
    phone: '+49 170 1234567',
    street: 'Example Street 12',
    postalCity: '80331 Munich',
    country: 'Germany',
    referral: 'Google search',
    requests: '',
    newsletter: false,
};
