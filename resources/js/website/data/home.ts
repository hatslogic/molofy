export type TrustItem = {
    icon: string;
    title: string;
    text: string;
};

export type AboutStat = {
    value: string;
    label: string;
};

export type FeaturedBoat = {
    id: number;
    slug: string;
    title: string;
    location: string;
    description: string;
    image: string;
    duration: string;
    capacity: string;
    vessel: string;
    vesselIcon?: string;
    priceFrom: string;
    isNew?: boolean;
};

export type GalleryItem = {
    src: string;
    caption: string;
    alt: string;
    wide?: boolean;
    tall?: boolean;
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

export const trustItems: TrustItem[] = [
    {
        icon: 'badge-check',
        title: 'Handpicked boats',
        text: 'Small groups and local crews',
    },
    {
        icon: 'tag',
        title: 'Transparent prices',
        text: 'Final prices with no extras',
    },
    {
        icon: 'wallet',
        title: 'Only 10% online',
        text: 'Pay the rest on site',
    },
    {
        icon: 'cloud-sun',
        title: 'Weather-safe booking',
        text: 'Free rebooking support',
    },
];

export const aboutChecks: string[] = [
    'Handpicked boats and local skippers',
    'Final prices with no hidden fees',
    'Secure your spot with a 10% deposit, pay the rest on site',
];

export const aboutStats: AboutStat[] = [
    { value: '3', label: 'selected experiences' },
    { value: '3', label: 'departure harbours' },
    { value: '3+', label: 'languages on board' },
];

export const featuredBoats: FeaturedBoat[] = [
    {
        id: 1,
        slug: 'discover-the-caribbean-of-europe',
        title: 'Discover the Caribbean of Europe',
        location: 'Port of Palau',
        description:
            'Explore the islands, crystal-clear water and beaches of the La Maddalena Archipelago.',
        image: '/images/website/boat-day-excursion.jpg',
        duration: '7 hours',
        capacity: 'Up to 12 guests',
        vessel: 'Motor yacht',
        vesselIcon: 'ship',
        priceFrom: '€150',
        isNew: true,
    },
    {
        id: 2,
        slug: 'maddalena-sailing-day',
        title: 'Maddalena sailing day',
        location: 'Cannigione',
        description:
            'A calm day under sail on a classic yacht, with swim stops in quiet coves.',
        image: '/images/website/boat-sailing-yacht.jpg',
        duration: '8.5 hours',
        capacity: 'Up to 8 guests',
        vessel: 'Sailing yacht',
        vesselIcon: 'sailboat',
        priceFrom: '€135',
    },
    {
        id: 3,
        slug: 'private-motor-yacht',
        title: 'Private motor yacht',
        location: 'Porto Cervo',
        description:
            'A private charter for your group, with flexible stops around the archipelago.',
        image: '/images/website/boat-motor-yacht.jpg',
        duration: 'Full day',
        capacity: 'Private group',
        vessel: 'Motor yacht',
        vesselIcon: 'ship',
        priceFrom: '€890',
    },
];

export const galleryItems: GalleryItem[] = [
    {
        src: '/images/website/gallery-cove.jpg',
        caption: 'Hidden coves',
        alt: 'Clear water around a rocky Mediterranean cove',
        wide: true,
        tall: true,
    },
    {
        src: '/images/website/gallery-on-deck.jpg',
        caption: 'Life on deck',
        alt: 'View from a boat deck looking out to open sea',
        tall: true,
    },
    {
        src: '/images/website/gallery-cliff.jpg',
        caption: 'Sardinian granite',
        alt: 'Granite cliff rising from deep blue water in Sardinia',
        tall: true,
    },
    {
        src: '/images/website/gallery-sunset.jpg',
        caption: 'Golden hour',
        alt: 'Orange sunset over calm Sardinian sea',
        tall: true,
    },
    {
        src: '/images/website/gallery-shallows.jpg',
        caption: 'Turquoise shallows',
        alt: 'Turquoise shallow water with boats on the horizon',
        wide: true,
    },
    {
        src: '/images/website/gallery-aerial-coast.jpg',
        caption: 'From above',
        alt: 'Aerial view of a green rocky headland in turquoise water',
        tall: true,
    },
    {
        src: '/images/website/gallery-anchorage.jpg',
        caption: 'Quiet anchorages',
        alt: 'Sailing yachts anchored in a calm bay',
    },
    {
        src: '/images/website/gallery-marina.jpg',
        caption: 'Sardinian marinas',
        alt: 'Sailboats lined up in a Sardinian marina',
    },
];

export const whyCards: WhyCard[] = [
    {
        icon: 'badge-check',
        title: 'Handpicked boats',
        text: 'From day trips to private yacht charters, every experience is carefully chosen so your day on the water feels right.',
    },
    {
        icon: 'tag',
        title: 'Transparent final prices',
        text: 'The price you see when booking is the final price. No hidden fees and no extras on the day of the trip.',
    },
    {
        icon: 'wallet',
        title: 'Easy booking, small deposit',
        text: 'Book in three simple steps and secure your place with a 10% online deposit. Pay the rest on site, cash or card.',
    },
    {
        icon: 'cloud-sun',
        title: 'Safe in any weather',
        text: 'If the provider cancels because of bad weather, MOLOFY helps you with a refund or rebooking.',
    },
    {
        icon: 'shield',
        title: 'Safe and comfortable',
        text: 'Experienced skippers, life jackets for all ages, shade on board and small groups — never more than 12 guests.',
    },
    {
        icon: 'headset',
        title: 'Personal support',
        text: 'Questions before or after your trip? Our team and crews speak German, English and Italian and are happy to help.',
    },
];

export const howSteps: HowStep[] = [
    {
        step: '1',
        title: 'Choose a boat',
        text: 'Compare experiences, routes and prices.',
    },
    {
        step: '2',
        title: 'Pick date and guests',
        text: 'See a live price breakdown as you choose.',
    },
    {
        step: '3',
        title: 'Confirm and cast off',
        text: '10% deposit online, remainder on site.',
    },
];
