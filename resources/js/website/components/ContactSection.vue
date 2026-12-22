<script setup lang="ts">
import { useTranslations } from '@/composables/useTranslations';
import SectionHead from './SectionHead.vue';

const { t } = useTranslations();
</script>

<template>
    <section
        class="section contact"
        id="contact"
        aria-labelledby="contactTitle"
    >
        <picture class="contact__media" aria-hidden="true">
            <source
                media="(max-width: 760px)"
                srcset="/images/website/contact-bg-mobile.webp"
                type="image/webp"
            />
            <source
                media="(max-width: 760px)"
                srcset="/images/website/contact-bg-mobile.jpg"
                type="image/jpeg"
            />
            <source
                media="(max-width: 1100px)"
                srcset="/images/website/contact-bg-tablet.webp"
                type="image/webp"
            />
            <source
                media="(max-width: 1100px)"
                srcset="/images/website/contact-bg-tablet.jpg"
                type="image/jpeg"
            />
            <source
                srcset="/images/website/contact-bg.webp"
                type="image/webp"
            />
            <img
                src="/images/website/gallery-anchorage.jpg"
                alt=""
                width="1600"
                height="900"
                loading="lazy"
                decoding="async"
            />
        </picture>
        <div class="contact__overlay" aria-hidden="true"></div>

        <div class="container contact__grid">
            <div class="contact__info">
                <SectionHead
                    light
                    :eyebrow="t('Contact')"
                    title-id="contactTitle"
                    :title-html="
                        t('Let’s plan your <em>perfect day</em> at sea')
                    "
                    :text="
                        t(
                            'Have a question about a boat, a special occasion or a larger group? Call or write to us – our team in Palau will get back to you.',
                        )
                    "
                />

                <ul class="contact__list">
                    <li>
                        <span>
                            <i class="icon-phone" aria-hidden="true"></i>
                        </span>
                        <div>
                            <strong>{{ t('Call') }}</strong>
                            <a href="tel:+390789123456">+39 0789 123 456</a>
                        </div>
                    </li>
                    <li>
                        <span>
                            <i class="icon-mail" aria-hidden="true"></i>
                        </span>
                        <div>
                            <strong>{{ t('Email') }}</strong>
                            <a href="mailto:hello@molofy.com"
                                >hello@molofy.com</a
                            >
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.contact {
    position: relative;
    overflow: hidden;
    isolation: isolate;
    background: $navy-900;
    color: rgba($white, 0.75);

    .section-title {
        color: $white;

        em {
            color: $gold;
        }
    }

    .section-text {
        color: rgba($white, 0.75);
    }
}

.contact__media {
    display: block;
    position: absolute;
    inset: 0;
    z-index: -2;

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
    }
}

.contact__overlay {
    position: absolute;
    inset: 0;
    z-index: -1;
    background: linear-gradient(
        90deg,
        rgba($navy-900, 0.95) 0%,
        rgba($navy-900, 0.85) 50%,
        rgba($navy-900, 0.55) 100%
    );
}

.contact__grid {
    display: grid;
    grid-template-columns: 1fr minmax(0, 480px);
    gap: 80px;
    align-items: center;

    @media (max-width: $tablet-lg) {
        grid-template-columns: 1fr;
        gap: 48px;
    }
}

.contact__list {
    display: grid;
    gap: 22px;
    margin-top: 36px;
    list-style: none;

    li {
        display: flex;
        gap: 16px;
        align-items: flex-start;
    }

    li > span {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 46px;
        height: 46px;
        border: 1px solid rgba($gold, 0.45);
        border-radius: 50%;
        color: $gold;
    }

    strong {
        display: block;
        color: $white;
        font-weight: 500;
    }

    a {
        font-weight: 400;

        &:hover {
            color: $gold-300;
        }
    }
}
</style>
