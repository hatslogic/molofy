import { home } from '@/routes';
import { index as boats } from '@/routes/boats';
import { create as booking } from '@/routes/booking';

export type WebsiteMenuItem = {
    label: string;
    href: string;
    exact: boolean;
};

export type WebsiteLanguage = {
    code: string;
    label: string;
    lang: string;
};

export const websiteMenu: WebsiteMenuItem[] = [
    { label: 'Home', href: home.url(), exact: true },
    { label: 'Our boats', href: boats.url(), exact: false },
    { label: 'About us', href: `${home.url()}#about`, exact: true },
    { label: 'Gallery', href: `${home.url()}#gallery`, exact: true },
    { label: 'Contact', href: `${home.url()}#contact`, exact: true },
];

export const websiteLanguages: WebsiteLanguage[] = [
    { code: 'DE', label: 'Deutsch', lang: 'de' },
    { code: 'EN', label: 'English', lang: 'en' },
    { code: 'IT', label: 'Italiano', lang: 'it' },
];

export const bookingHref = booking.url();
