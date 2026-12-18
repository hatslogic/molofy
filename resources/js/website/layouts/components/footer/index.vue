<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { home } from '@/routes';
import { show as boatShow } from '@/routes/boats';
import type { WebsiteFooterExperience } from '@/types';
import { bookingHref, websiteMenu } from '@/website/data/header';
import { scrollToHash } from '@/website/utils/scrollToHash';
import FooterBottom from './FooterBottom.vue';
import {
    footerBlurb,
    footerContact,
    footerSocial,
} from '@/website/data/footer';

const page = usePage();
const { t } = useTranslations();
const isHome = computed(() => page.url.split(/[?#]/)[0] === home.url());

const footerExperiences = computed((): WebsiteFooterExperience[] => {
    const experiences = page.props.footerExperiences;

    return Array.isArray(experiences) ? experiences : [];
});

/**
 * On the home page, scroll to section hashes instead of a full Inertia visit.
 */
const handleExploreClick = (href: string, event: MouseEvent): void => {
    const hashIndex = href.indexOf('#');
    if (hashIndex === -1 || !isHome.value) {
        return;
    }

    event.preventDefault();
    const hash = href.slice(hashIndex);
    window.history.pushState({}, '', `${home.url()}${hash}`);
    scrollToHash(hash);
};
</script>

<template>
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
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
                <p>{{ t(footerBlurb) }}</p>
                <ul class="social" :aria-label="t('Social Media')">
                    <li v-for="item in footerSocial" :key="item.href">
                        <a
                            :href="item.href"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="t(item.label)"
                        >
                            <i
                                :class="`icon-${item.icon}`"
                                aria-hidden="true"
                            ></i>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>{{ t('Explore') }}</h3>
                <ul>
                    <li v-for="item in websiteMenu" :key="item.href">
                        <Link
                            :href="item.href"
                            @click="handleExploreClick(item.href, $event)"
                            >{{ t(item.label) }}</Link
                        >
                    </li>
                    <li>
                        <Link :href="bookingHref">{{ t('Book Now') }}</Link>
                    </li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>{{ t('Experiences') }}</h3>
                <ul>
                    <li
                        v-for="experience in footerExperiences"
                        :key="experience.slug"
                    >
                        <Link :href="boatShow.url(experience.slug)">{{
                            experience.label
                        }}</Link>
                    </li>
                </ul>
            </div>

            <div class="footer-col footer-contact">
                <h3>{{ t('Contact') }}</h3>
                <ul>
                    <li v-for="item in footerContact" :key="item.href">
                        <i :class="`icon-${item.icon}`" aria-hidden="true"></i>
                        <a :href="item.href">{{ item.label }}</a>
                    </li>
                </ul>
            </div>
        </div>

        <FooterBottom />
    </footer>
</template>

<style lang="scss">
@use '../../../scss/variables' as *;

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

.site-footer {
    position: relative;
    background: $navy-900;
    color: rgba($white, 0.7);
    font-size: $text-md;
    border-top: 3px solid $gold;

    h3 {
        margin: 0 0 20px;
        font-family: $font-body;
        font-size: $text-sm;
        font-weight: 600;
        letter-spacing: 3px;
        text-transform: uppercase;
        color: $gold;
    }
}

.footer-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1.25fr 1.4fr;
    gap: 48px;
    padding: 80px 0 56px;

    @media (max-width: $desktop-md) {
        grid-template-columns: 1.4fr 1fr 1fr;
    }

    @media (max-width: $tablet-lg) {
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        padding-top: 64px;
    }

    @media (max-width: $tablet-md) {
        grid-template-columns: 1fr;
        gap: 32px;
        padding: 80px 15px 56px;
    }
}

.footer-brand {
    .brand {
        margin-bottom: 4px;
    }

    p {
        margin: 20px 0 24px;
        max-width: 340px;
    }

    @media (max-width: $tablet-lg) {
        grid-column: 1 / -1;
    }
}

.footer-col {
    ul {
        list-style: none;
        display: grid;
        gap: 10px;
        margin: 0;
        padding: 0;
    }

    a {
        transition:
            color 0.2s,
            padding 0.2s;

        &:hover {
            color: $white;
            padding-left: 4px;
        }
    }
}

.footer-contact {
    li {
        display: flex;
        gap: 12px;
        align-items: flex-start;
    }

    [class^='icon-'] {
        margin-top: 4px;
        color: $gold;
    }

    @media (max-width: $desktop-md) {
        grid-column: span 3;

        ul {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: $tablet-lg) {
        grid-column: 1 / -1;
    }

    @media (max-width: $tablet-md) {
        ul {
            grid-template-columns: 1fr;
        }
    }
}

.social {
    display: flex;
    gap: 10px;
    list-style: none;
    margin: 0;
    padding: 0;

    a {
        display: grid;
        place-items: center;
        width: 40px;
        height: 40px;
        border: 1px solid rgba($white, 0.18);
        border-radius: 50%;
        color: $white;
        transition:
            background-color 0.25s,
            border-color 0.25s,
            color 0.25s,
            transform 0.25s;

        &:hover {
            background: $gold;
            border-color: $gold;
            color: $navy;
            transform: translateY(-2px);
        }
    }
}
</style>
