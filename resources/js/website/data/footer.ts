import { show as boatShow } from '@/routes/boats';

export type FooterLink = {
    label: string;
    href: string;
};

export type FooterSocialLink = {
    label: string;
    href: string;
    icon: 'instagram' | 'facebook' | 'youtube';
};

export type FooterContactItem = {
    label: string;
    href: string;
    type: 'phone' | 'email';
    icon: 'phone' | 'mail';
};

export const footerExperiences: FooterLink[] = [
    {
        label: 'Discover the Caribbean of Europe',
        href: boatShow.url('discover-the-caribbean-of-europe'),
    },
    {
        label: 'Maddalena sailing day',
        href: boatShow.url('maddalena-sailing-day'),
    },
    {
        label: 'Private motor yacht',
        href: boatShow.url('private-motor-yacht'),
    },
];

export const footerSocial: FooterSocialLink[] = [
    {
        label: 'MOLOFY on Instagram',
        href: 'https://www.instagram.com/',
        icon: 'instagram',
    },
    {
        label: 'MOLOFY on Facebook',
        href: 'https://www.facebook.com/',
        icon: 'facebook',
    },
    {
        label: 'MOLOFY on YouTube',
        href: 'https://www.youtube.com/',
        icon: 'youtube',
    },
];

export const footerContact: FooterContactItem[] = [
    {
        label: '+39 0789 123 456',
        href: 'tel:+390789123456',
        type: 'phone',
        icon: 'phone',
    },
    {
        label: 'hello@molofy.com',
        href: 'mailto:hello@molofy.com',
        type: 'email',
        icon: 'mail',
    },
];

export const footerBlurb =
    'Boat tours with heart. Handpicked boat experiences in the La Maddalena Archipelago – the Caribbean of Europe. Transparent prices, local crews.';
