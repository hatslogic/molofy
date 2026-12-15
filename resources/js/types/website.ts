export type WebsiteExperience = {
    id: number;
    slug: string;
    title: string;
    short_description: string;
};

export type WebsiteExperienceDetail = WebsiteExperience & {
    description: string;
    duration_minutes: number;
    price_from: string | null;
};

export type WebsiteBoatIndexPageProps = {
    experiences: WebsiteExperience[];
};

export type WebsiteBoatShowPageProps = {
    experience: WebsiteExperienceDetail;
};

export type WebsiteBookingPageProps = {
    boat?: string | null;
};
