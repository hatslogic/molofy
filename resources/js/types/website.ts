export type WebsiteExperienceCard = {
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
};

export type WebsiteFooterExperience = {
    label: string;
    slug: string;
};

export type WebsiteBoatAmenity = {
    icon: string;
    label: string;
};

export type WebsiteDeposit = {
    rule_type: 'percentage' | 'fixed_per_seat';
    percentage: number | null;
    fixed_amount: number | null;
};

export type WebsiteExperienceDetail = {
    id: number;
    slug: string;
    name: string;
    headline: string;
    typeLabel: string;
    vessel: string;
    location: string;
    departure: string;
    capacity: number;
    priceAdult: string;
    priceChild: string;
    adultLabel?: string;
    childLabel?: string;
    adultAgeRange?: string | null;
    childAgeRange?: string | null;
    languages: string[];
    included: string[];
    bring?: string[];
    itinerary?: string[];
    requirements?: string[];
    gallery: string[];
    intro: string;
    description: string[];
    specs: Record<string, string>;
    amenities: WebsiteBoatAmenity[];
    time: string;
    duration: string;
    guidelines: string[];
    policy: string[];
    deposit: WebsiteDeposit;
};

export type WebsiteAvailabilityDay = {
    free: number;
    status: 'past' | 'closed' | 'full' | 'few' | 'available';
    time?: string;
    adultPrice?: string;
    childPrice?: string;
};

export type WebsiteAvailabilityMap = Record<string, WebsiteAvailabilityDay>;

export type WebsiteBoatIndexFilters = {
    date?: string | null;
    guests?: number | null;
};

export type WebsiteBoatIndexPageProps = {
    experiences: WebsiteExperienceCard[];
    filters?: WebsiteBoatIndexFilters;
};

export type WebsiteBoatShowPageProps = {
    experience: WebsiteExperienceDetail;
    related: WebsiteExperienceCard[];
    availability: WebsiteAvailabilityMap;
};

export type WebsiteGalleryItem = {
    src: string;
    caption: string;
    alt: string;
    wide?: boolean;
    tall?: boolean;
    path?: string;
    filename?: string;
};

export type WebsiteHomePageProps = {
    experiences: WebsiteExperienceCard[];
    depositPercentage?: number;
    galleryItems?: WebsiteGalleryItem[];
};

export type WebsiteGalleryPageProps = {
    galleryItems?: WebsiteGalleryItem[];
};

export type WebsiteMoney = {
    cents: number;
    formatted: string;
};

export type WebsiteBookingQuoteLine = {
    label: string;
    detail: string;
    quantity: number;
    unit: WebsiteMoney;
    lineTotal: WebsiteMoney;
};

export type WebsiteBookingQuote = {
    adult: WebsiteMoney;
    child: WebsiteMoney;
    guests: number;
    lines: WebsiteBookingQuoteLine[];
    total: WebsiteMoney;
    deposit: WebsiteMoney;
    balance: WebsiteMoney;
    depositLabel: string;
};

export type WebsiteBookingVisitor = {
    firstName: string;
    lastName: string;
    email: string;
    phone: string;
    street: string;
    postalCity: string;
    country: string;
    referral: string;
    requests: string | null;
    newsletter: boolean;
};

export type WebsiteConfirmedBooking = {
    reference: string;
    status: string;
    date: string | null;
    adults: number;
    children: number;
    total: number;
    deposit: number;
    balance: number;
    lines: Array<{
        label: string;
        detail: string;
        amount: number;
    }>;
    quote: WebsiteBookingQuote;
    experience: WebsiteExperienceDetail | null;
    visitor: WebsiteBookingVisitor;
    qrPayload: string;
};

export type WebsiteBookingPageProps = {
    boat?: string | null;
    experience?: WebsiteExperienceDetail | null;
    experiences?: WebsiteExperienceCard[];
    availability?: WebsiteAvailabilityMap;
    date?: string | null;
    adults?: number | null;
    children?: number | null;
    reference?: string | null;
    visitor?: WebsiteBookingVisitor | null;
    booking?: WebsiteConfirmedBooking | null;
    quote?: WebsiteBookingQuote | null;
    captchaKey?: string | null;
};
