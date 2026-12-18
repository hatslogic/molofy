export type TrustItem = {
    icon: string;
    title: string;
    text: string;
};

export type AboutStat = {
    value: string;
    label: string;
};

export type WhyCard = {
    icon: string;
    title: string;
    text: string;
};

export type HowStep = {
    step: string;
    title: string;
    text: string;
};

/** Placeholder replaced with the active global deposit percentage. */
const DEPOSIT = '{deposit}';

export const trustItems: TrustItem[] = [
    {
        icon: 'badge-check',
        title: 'Handpicked Boats',
        text: 'Small groups and local crews',
    },
    {
        icon: 'tag',
        title: 'Transparent Prices',
        text: 'Final prices with no extras',
    },
    {
        icon: 'wallet',
        title: 'Only {deposit}% online',
        text: 'Pay the rest on site',
    },
    {
        icon: 'cloud-sun',
        title: 'Weather-Safe Booking',
        text: 'Free rebooking support',
    },
];

export const aboutChecks: string[] = [
    'Handpicked boats and local skippers',
    'Final prices with no hidden fees',
    'Secure your spot with a {deposit}% deposit, pay the rest on site',
];

export const aboutStats: AboutStat[] = [
    { value: '3', label: 'Selected Experiences' },
    { value: '3', label: 'Departure Harbours' },
    { value: '3+', label: 'Languages on Board' },
];

export const whyCards: WhyCard[] = [
    {
        icon: 'badge-check',
        title: 'Handpicked Boats',
        text: 'From day trips to private yacht charters, every experience is carefully chosen so your day on the water feels right.',
    },
    {
        icon: 'tag',
        title: 'Transparent Final Prices',
        text: 'The price you see when booking is the final price. No hidden fees and no extras on the day of the trip.',
    },
    {
        icon: 'wallet',
        title: 'Easy Booking, Small Deposit',
        text: 'Book in three simple steps and secure your place with a {deposit}% online deposit. Pay the rest on site, cash or card.',
    },
    {
        icon: 'cloud-sun',
        title: 'Safe in Any Weather',
        text: 'If the provider cancels because of bad weather, MOLOFY helps you with a refund or rebooking.',
    },
    {
        icon: 'shield',
        title: 'Safe and Comfortable',
        text: 'Experienced skippers, life jackets for all ages, shade on board and small groups — never more than 12 guests.',
    },
    {
        icon: 'headset',
        title: 'Personal Support',
        text: 'Questions before or after your trip? Our team and crews speak German, English and Italian and are happy to help.',
    },
];

export const howSteps: HowStep[] = [
    {
        step: '1',
        title: 'Choose a Boat',
        text: 'Compare experiences, routes and prices.',
    },
    {
        step: '2',
        title: 'Pick Date and Guests',
        text: 'See a live price breakdown as you choose.',
    },
    {
        step: '3',
        title: 'Confirm and Cast Off',
        text: '{deposit}% deposit online, remainder on site.',
    },
];

/**
 * Format a deposit percentage for interpolation tokens.
 */
export function depositPercentValue(percent: number): string {
    return Number.isInteger(percent)
        ? String(percent)
        : String(Number(percent.toFixed(2)));
}

/**
 * Replacement map for `{deposit}` in translation keys.
 */
export function depositParams(percent: number): { deposit: string } {
    return { deposit: depositPercentValue(percent) };
}

/**
 * Replace the deposit placeholder in marketing copy.
 */
export function withDeposit(text: string, percent: number): string {
    return text.replaceAll(DEPOSIT, depositPercentValue(percent));
}
