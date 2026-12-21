<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { home } from '@/routes';
import {
    bookingHref,
    websiteLanguages,
    websiteMenu,
    type WebsiteLanguage,
    type WebsiteMenuItem,
} from '@/website/data/header';
import { scrollToHash } from '@/website/utils/scrollToHash';

const page = usePage();
const { t, locale, setLocale } = useTranslations();
const path = computed<string>(() => page.url.split(/[?#]/)[0]);
const isHome = computed(() => path.value === home.url());

const langMenu = ref<HTMLElement | null>(null);
const navToggle = ref<HTMLElement | null>(null);
const navDropdown = ref<HTMLElement | null>(null);
const langOpen = ref(false);
const navOpen = ref(false);
const isScrolled = ref(false);

/**
 * Resolve the active language option from the shared locale prop.
 */
const selectedLang = computed<WebsiteLanguage>(() => {
    return (
        websiteLanguages.find((language) => language.lang === locale.value) ??
        websiteLanguages[1]
    );
});

/**
 * Path portion of a menu href (hash/query stripped).
 */
const itemPath = (href: string): string => href.split(/[?#]/)[0] || '/';

/**
 * Check whether a menu item matches the current page.
 */
const isActive = (item: WebsiteMenuItem): boolean => {
    const hrefPath = itemPath(item.href);

    // Home-section anchors (#about, #gallery, #contact) are not page routes.
    if (hrefPath === home.url() && item.href.includes('#')) {
        return false;
    }

    return item.exact
        ? path.value === hrefPath
        : path.value === hrefPath || path.value.startsWith(`${hrefPath}/`);
};

/**
 * On the home page, scroll to section hashes instead of a full Inertia visit.
 */
const handleNavClick = (item: WebsiteMenuItem, event: MouseEvent): void => {
    closeNavMenu();

    const hashIndex = item.href.indexOf('#');
    if (hashIndex === -1 || !isHome.value) {
        return;
    }

    event.preventDefault();
    const hash = item.href.slice(hashIndex);
    window.history.pushState({}, '', `${home.url()}${hash}`);
    scrollToHash(hash);
};

const toggleLangMenu = (): void => {
    langOpen.value = !langOpen.value;
    if (langOpen.value) {
        navOpen.value = false;
    }
};

const toggleNavMenu = (): void => {
    navOpen.value = !navOpen.value;
    if (navOpen.value) {
        langOpen.value = false;
    }
};

const closeNavMenu = (): void => {
    navOpen.value = false;
};

/**
 * Persist the selected website locale via the locale route.
 */
const selectLanguage = (language: WebsiteLanguage): void => {
    langOpen.value = false;
    setLocale(language.lang);
};

const onDocumentClick = (event: MouseEvent): void => {
    const target = event.target as Node;

    if (!langMenu.value?.contains(target)) {
        langOpen.value = false;
    }

    if (
        !navToggle.value?.contains(target) &&
        !navDropdown.value?.contains(target)
    ) {
        navOpen.value = false;
    }
};

const onScroll = (): void => {
    isScrolled.value = window.scrollY > 40;
};

watch(
    () => page.url,
    () => {
        navOpen.value = false;
        langOpen.value = false;
    },
);

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    window.removeEventListener('scroll', onScroll);
});
</script>

<template>
    <div
        class="site-top"
        :class="{
            'is-transparent': isHome,
            'is-scrolled': isScrolled,
        }"
    >
        <header class="site-header">
            <div class="container header-inner">
                <Link
                    :href="home()"
                    class="brand"
                    :aria-label="t('Molofy – Home')"
                >
                    <img
                        class="brand-logo"
                        src="/images/logo.png"
                        alt="Molofy"
                        width="160"
                        height="40"
                        decoding="async"
                    />
                </Link>

                <nav class="main-nav" :aria-label="t('Main navigation')">
                    <ul class="nav-list">
                        <li v-for="item in websiteMenu" :key="item.href">
                            <Link
                                :href="item.href"
                                class="site-nav-link"
                                :class="{ 'is-active': isActive(item) }"
                                :aria-current="
                                    isActive(item) ? 'page' : undefined
                                "
                                @click="handleNavClick(item, $event)"
                            >
                                {{ t(item.label) }}
                            </Link>
                        </li>
                    </ul>

                    <Link :href="bookingHref" class="btn btn-gold nav-cta">
                        {{ t('Book Now') }}
                        <i class="icon-arrow-right" aria-hidden="true"></i>
                    </Link>
                </nav>

                <div ref="langMenu" class="lang-menu">
                    <button
                        type="button"
                        class="lang-toggle"
                        :aria-expanded="langOpen"
                        aria-controls="langList"
                        :aria-label="
                            t('Language: {label}', {
                                label: selectedLang.label,
                            })
                        "
                        @click.stop="toggleLangMenu"
                    >
                        <i class="icon-globe" aria-hidden="true"></i>
                        <span>{{ selectedLang.code }}</span>
                        <i
                            class="icon-chevron-down lang-caret"
                            aria-hidden="true"
                        ></i>
                    </button>
                    <ul
                        v-show="langOpen"
                        id="langList"
                        class="lang-list"
                        role="listbox"
                    >
                        <li
                            v-for="language in websiteLanguages"
                            :key="language.code"
                        >
                            <button
                                type="button"
                                class="lang-option"
                                :lang="language.lang"
                                :aria-current="
                                    selectedLang.code === language.code
                                        ? 'true'
                                        : undefined
                                "
                                role="option"
                                :aria-selected="
                                    selectedLang.code === language.code
                                "
                                @click="selectLanguage(language)"
                            >
                                <span>{{ language.label }}</span>
                                <i
                                    v-if="selectedLang.code === language.code"
                                    class="icon-check"
                                    aria-hidden="true"
                                ></i>
                                <small v-else>{{ language.code }}</small>
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="nav-menu">
                    <button
                        ref="navToggle"
                        class="nav-toggle"
                        type="button"
                        :aria-label="t('Menu')"
                        aria-controls="navDropdown"
                        :aria-expanded="navOpen"
                        :class="{ 'is-open': navOpen }"
                        @click.stop="toggleNavMenu"
                    >
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>
            </div>

            <div
                ref="navDropdown"
                id="navDropdown"
                class="nav-dropdown"
                :class="{ 'is-open': navOpen }"
                role="menu"
                :aria-hidden="!navOpen"
            >
                <div class="container nav-dropdown__inner">
                    <nav :aria-label="t('Mobile navigation')">
                        <ul class="nav-dropdown__list">
                            <li v-for="item in websiteMenu" :key="item.href">
                                <Link
                                    :href="item.href"
                                    class="nav-dropdown__link"
                                    :class="{
                                        'is-active': isActive(item),
                                    }"
                                    role="menuitem"
                                    :aria-current="
                                        isActive(item) ? 'page' : undefined
                                    "
                                    @click="handleNavClick(item, $event)"
                                >
                                    {{ t(item.label) }}
                                </Link>
                            </li>
                        </ul>
                    </nav>

                    <Link
                        :href="bookingHref"
                        class="btn btn-gold nav-dropdown__cta"
                        @click="closeNavMenu"
                    >
                        {{ t('Book Now') }}
                        <i class="icon-arrow-right" aria-hidden="true"></i>
                    </Link>
                </div>
            </div>
        </header>
    </div>
</template>

<style lang="scss">
@use '../../../scss/variables' as *;

.site-header {
    position: relative;
}

.site-top {
    position: fixed;
    inset: 0 0 auto;
    z-index: 100;
    background: $navy;
    border-bottom: 1px solid rgba($gold, 0.55);
    transition:
        background-color 0.35s $ease,
        box-shadow 0.35s $ease,
        border-color 0.35s;

    &.is-transparent {
        background: linear-gradient(
            180deg,
            rgba($navy-950, 0.65),
            rgba($navy-950, 0)
        );
        border-bottom-color: transparent;
    }

    &.is-scrolled,
    &.is-transparent.is-scrolled {
        background: rgba($navy, 0.97);
        border-bottom-color: rgba($gold, 0.55);
        box-shadow: 0 10px 30px -18px rgba($black, 0.6);
    }

    &.is-transparent .notice-bar {
        background: rgba($navy-950, 0.7);
    }

    &.is-scrolled .notice-bar {
        max-height: 0;
        opacity: 0;
    }

    &.is-scrolled .header-inner {
        height: 68px;
    }
}

.header-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    height: 76px;
    transition: height 0.3s $ease;

    @media (max-width: $tablet-lg) {
        gap: 12px;
        height: 64px;
    }
}

.brand {
    display: inline-flex;
    align-items: center;
}

.brand-logo {
    display: block;
    width: auto;
    height: 40px;

    @media (max-width: $mobile-md) {
        height: 32px;
    }
}

.main-nav {
    display: flex;
    align-items: center;
    gap: 36px;
    margin-left: auto;

    @media (max-width: $desktop-md) {
        gap: 20px;
    }

    @media (max-width: $tablet-lg) {
        display: none;
    }
}

.nav-list {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.site-nav-link {
    position: relative;
    display: block;
    padding: 8px 14px;
    font-size: $text-sm;
    font-weight: 500;
    line-height: 1.7;
    color: rgba($white, 0.85);
    transition: color 0.2s;

    @media (max-width: $desktop-md) {
        padding-inline: 10px;
    }

    &::after {
        content: '';
        position: absolute;
        left: 14px;
        right: 14px;
        bottom: 2px;
        height: 1.5px;
        background: $gold;
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 0.3s $ease;
    }

    &:hover,
    &.is-active {
        color: $white;

        &::after {
            transform: scaleX(1);
        }
    }
}

.nav-cta {
    padding: 11px 20px;
    font-size: $text-sm;

    [class^='icon-'] {
        font-size: $text-icon;
    }
}

.lang-menu {
    position: relative;

    @media (max-width: $tablet-lg) {
        margin-left: auto;
    }
}

.lang-toggle {
    display: flex;
    box-sizing: border-box;
    align-items: center;
    gap: 6px;
    height: 40px;
    padding: 0 12px;
    border: 1px solid rgba($white, 0.25);
    border-radius: 10px;
    background: transparent;
    color: $white;
    font-size: $text-sm;
    font-weight: 600;
    letter-spacing: 1px;
    cursor: pointer;
    transition:
        border-color 0.2s,
        background-color 0.2s;

    &:hover,
    &[aria-expanded='true'] {
        border-color: $gold;
        background: rgba($white, 0.06);
    }

    [class^='icon-'] {
        font-size: $text-icon;
        color: $gold;
    }

    .lang-caret {
        font-size: $text-sm;
        color: rgba($white, 0.7);
        transition: transform 0.25s $ease;
    }

    &[aria-expanded='true'] .lang-caret {
        transform: rotate(180deg);
    }
}

.lang-list {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    z-index: 5;
    min-width: 180px;
    padding: 6px;
    list-style: none;
    border: 1px solid $line;
    border-radius: $radius;
    background: $white;
    box-shadow: $shadow;
}

.lang-option {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    width: 100%;
    padding: 10px 12px;
    border: 0;
    border-radius: 8px;
    background: none;
    color: $navy;
    font-size: $text-sm;
    text-align: left;
    cursor: pointer;

    &:hover {
        background: $cream;
    }

    &[aria-current='true'] {
        font-weight: 600;
    }

    small {
        font-size: $text-sm;
        font-weight: 600;
        letter-spacing: 1px;
        color: $muted;
    }

    [class^='icon-'] {
        font-size: $text-icon;
        color: $gold-600;
    }
}

.nav-menu {
    position: relative;
    display: none;

    @media (max-width: $tablet-lg) {
        display: block;
    }
}

.nav-toggle {
    display: flex;
    box-sizing: border-box;
    width: 40px;
    height: 40px;
    padding: 10px 9px;
    border: 1px solid rgba($white, 0.25);
    border-radius: 10px;
    background: transparent;
    flex-direction: column;
    justify-content: space-between;
    cursor: pointer;
    transition:
        border-color 0.2s,
        background-color 0.2s;

    &:hover,
    &.is-open,
    &[aria-expanded='true'] {
        border-color: $gold;
        background: rgba($white, 0.06);
    }

    span {
        display: block;
        height: 2px;
        border-radius: 2px;
        background: $white;
        transition:
            transform 0.25s $ease,
            opacity 0.25s $ease,
            width 0.25s $ease;

        &:nth-child(2) {
            width: 70%;
            margin-left: auto;
        }
    }

    &.is-open span:nth-child(1) {
        transform: translateY(8px) rotate(45deg);
    }

    &.is-open span:nth-child(2) {
        opacity: 0;
        width: 0;
    }

    &.is-open span:nth-child(3) {
        transform: translateY(-8px) rotate(-45deg);
    }
}

.nav-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 5;
    width: 100%;
    max-height: 0;
    overflow: hidden;
    padding: 0;
    border-top: 1px solid transparent;
    background: $navy;
    box-shadow: none;
    pointer-events: none;
    visibility: hidden;
    transition:
        max-height 0.35s $ease,
        padding 0.35s $ease,
        border-color 0.35s $ease,
        box-shadow 0.35s $ease,
        visibility 0s linear 0.35s;

    &.is-open {
        max-height: 480px;
        padding: 16px 0 20px;
        border-top-color: rgba($gold, 0.35);
        box-shadow: 0 18px 40px -20px rgba($black, 0.55);
        pointer-events: auto;
        visibility: visible;
        transition:
            max-height 0.35s $ease,
            padding 0.35s $ease,
            border-color 0.35s $ease,
            box-shadow 0.35s $ease,
            visibility 0s linear 0s;
    }

    @media (min-width: #{$tablet-lg + 1px}) {
        display: none !important;
    }
}

.nav-dropdown__inner {
    display: grid;
    gap: 16px;
}

.nav-dropdown__list {
    display: grid;
    gap: 2px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.nav-dropdown__link {
    display: inline-block;
    padding: 12px 0;
    color: rgba($white, 0.85);
    font-size: $text-body;
    font-weight: 500;
    text-decoration: none;
    transition: color 0.2s $ease;

    &:hover {
        color: $white;
    }

    &.is-active {
        color: $white;
        font-weight: 600;
        text-decoration: underline;
        text-decoration-color: $gold;
        text-underline-offset: 6px;
        text-decoration-thickness: 1.5px;
    }
}

.nav-dropdown__cta {
    width: 100%;
}
</style>
