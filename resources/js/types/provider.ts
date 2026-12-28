export type ProviderExperience = {
    id: number;
    title: string;
    default_departure_time: string | null;
    default_return_time: string | null;
    is_active: boolean;
};

export type ProviderBoat = {
    id: number;
    name: string;
    boat_type: string;
    max_capacity: number;
    online_seat_limit: number;
    is_active: boolean;
    experiences: ProviderExperience[];
};

export type ProviderScanAccess = {
    scan_link: string | null;
    pin: string | null;
};

export type ProviderListItem = {
    id: number;
    company_name: string;
    contact_person: string;
    email: string;
    phone: string;
    accepted_payment_methods: string[];
    boats_count: number;
    experiences_count: number;
    boats: ProviderBoat[];
    scan_access: ProviderScanAccess | null;
};

export type ProviderPaginator = {
    data: ProviderListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export type ProviderIndexPageProps = {
    providers?: ProviderPaginator;
};

export type BoatExperienceFormData = {
    id: number;
    title: string;
    default_departure_time: string;
    default_return_time: string;
};

export type BoatEditFormData = {
    online_seat_limit: number;
    experiences: BoatExperienceFormData[];
};

export type ProviderCardProps = {
    readonly provider: ProviderListItem;
    readonly canEditBoats: boolean;
    readonly canRenew: boolean;
    readonly renewing: boolean;
};

export type ProviderCardEmits = {
    view: [provider: ProviderListItem];
    'edit-boat': [provider: ProviderListItem, boat: ProviderBoat];
    renew: [provider: ProviderListItem];
};

export type ProviderViewModalProps = {
    readonly provider: ProviderListItem | null;
};

export type BoatEditModalProps = {
    readonly provider: ProviderListItem | null;
    readonly boat: ProviderBoat | null;
};

export type BoatEditModalEmits = {
    saved: [];
};

export type ProviderBoatCategory = {
    id: number;
    code: string;
    name: string;
    min_age: number | null;
    max_age: number | null;
    base_price: string;
};

export type ProviderBoatSeason = {
    id: number;
    month: number;
    name: string;
};

export type ProviderBoatSeasonalPrice = {
    month: number;
    season_id: number;
    prices: Array<{
        category_id: number;
        price: string;
    }>;
};

export type ProviderBoatShowExperience = {
    id: number;
    title: string;
    default_departure_time: string | null;
    default_return_time: string | null;
    is_active: boolean;
    categories: ProviderBoatCategory[];
    seasonal_prices: ProviderBoatSeasonalPrice[];
};

export type ProviderBoatShow = {
    id: number;
    name: string;
    boat_type: string | null;
    max_capacity: number;
    online_seat_limit: number;
    is_active: boolean;
    provider: {
        id: number;
        company_name: string;
    };
    selected_experience_id: number | null;
    seasons: ProviderBoatSeason[];
    experiences: ProviderBoatShowExperience[];
};

export type ProviderBoatShowPageProps = {
    boat: ProviderBoatShow;
};

export type BoatTimesFormData = {
    experience_id: number;
    online_seat_limit: number;
    default_departure_time: string;
    default_return_time: string;
};

export type BoatBasePriceFormData = {
    experience_id: number;
    categories: Array<{
        id: number;
        base_price: number | string;
    }>;
};

export type BoatSeasonalPriceFormData = {
    experience_id: number;
    season_id: number | null;
    prices: Array<{
        category_id: number;
        price: number | string;
    }>;
};
