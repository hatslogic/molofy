import { about, contact, gallery, home } from '@/routes';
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
    { label: 'About us', href: about.url(), exact: true },
    { label: 'Gallery', href: gallery.url(), exact: true },
    { label: 'Contact', href: contact.url(), exact: true },
];

export const websiteLanguages: WebsiteLanguage[] = [
    { code: 'DE', label: 'Deutsch', lang: 'de' },
    { code: 'EN', label: 'English', lang: 'en' },
    { code: 'IT', label: 'Italiano', lang: 'it' },
];

export const bookingHref = booking.url();
