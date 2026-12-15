<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    dir="{{ config('localization.supported_locales.'.app()->getLocale().'.dir', 'ltr') }}"
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <link rel="icon" href="/favicon.ico?v=4" sizes="any">
        <link rel="icon" href="/favicon.png?v=4" type="image/png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=4">

        {{-- Preload critical weights; @font-face inlined so no extra CSS round-trip --}}
        <link
            rel="preload"
            href="{{ Vite::asset('resources/fonts/website/poppins-400-latin.woff2') }}"
            as="font"
            type="font/woff2"
            crossorigin
        >
        <link
            rel="preload"
            href="{{ Vite::asset('resources/fonts/website/playfair-display-700-latin.woff2') }}"
            as="font"
            type="font/woff2"
            crossorigin
        >
        <style>
            @font-face {
                font-family: 'Playfair Display';
                font-style: normal;
                font-weight: 500;
                font-display: swap;
                src: url('{{ Vite::asset('resources/fonts/website/playfair-display-500-latin.woff2') }}') format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Playfair Display';
                font-style: normal;
                font-weight: 600;
                font-display: swap;
                src: url('{{ Vite::asset('resources/fonts/website/playfair-display-600-latin.woff2') }}') format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Playfair Display';
                font-style: normal;
                font-weight: 700;
                font-display: swap;
                src: url('{{ Vite::asset('resources/fonts/website/playfair-display-700-latin.woff2') }}') format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Playfair Display';
                font-style: italic;
                font-weight: 500;
                font-display: swap;
                src: url('{{ Vite::asset('resources/fonts/website/playfair-display-500-italic-latin.woff2') }}') format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Playfair Display';
                font-style: italic;
                font-weight: 600;
                font-display: swap;
                src: url('{{ Vite::asset('resources/fonts/website/playfair-display-600-italic-latin.woff2') }}') format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Poppins';
                font-style: normal;
                font-weight: 300;
                font-display: swap;
                src: url('{{ Vite::asset('resources/fonts/website/poppins-300-latin.woff2') }}') format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Poppins';
                font-style: normal;
                font-weight: 400;
                font-display: swap;
                src: url('{{ Vite::asset('resources/fonts/website/poppins-400-latin.woff2') }}') format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Poppins';
                font-style: normal;
                font-weight: 500;
                font-display: swap;
                src: url('{{ Vite::asset('resources/fonts/website/poppins-500-latin.woff2') }}') format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Poppins';
                font-style: normal;
                font-weight: 600;
                font-display: swap;
                src: url('{{ Vite::asset('resources/fonts/website/poppins-600-latin.woff2') }}') format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
        </style>
        @vite(['resources/js/website/website.scss', 'resources/js/website.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
