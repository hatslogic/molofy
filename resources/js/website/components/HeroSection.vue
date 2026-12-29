<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { index as boatsIndex } from '@/routes/boats';
import { toISODate } from '@/website/utils/availability';
import EmphasisText from './EmphasisText.vue';

const { t } = useTranslations();

const date = ref(toISODate(new Date()));
const guests = ref(2);
const error = ref('');

/**
 * Navigate to the boats list with the chosen date and guest count.
 */
function submitSearch(): void {
    error.value = '';

    if (!/^\d{4}-\d{2}-\d{2}$/.test(date.value)) {
        error.value = t('Please choose a date.');

        return;
    }

    const guestCount = Math.min(12, Math.max(1, Number(guests.value) || 1));

    router.get(
        boatsIndex.url({
            query: {
                date: date.value,
                guests: guestCount,
            },
        }),
    );
}
</script>

<template>
    <section class="hero" id="top" aria-labelledby="heroTitle">
        <picture class="hero__media">
            <source
                media="(max-width: 760px)"
                srcset="/images/website/hero-mobile.webp"
                type="image/webp"
            />
            <source
                media="(max-width: 760px)"
                srcset="/images/website/hero-mobile.jpg"
                type="image/jpeg"
            />
            <source
                media="(max-width: 1100px)"
                srcset="/images/website/hero-tablet.webp"
                type="image/webp"
            />
            <source
                media="(max-width: 1100px)"
                srcset="/images/website/hero-tablet.jpg"
                type="image/jpeg"
            />
            <source srcset="/images/website/hero.webp" type="image/webp" />
            <img
                src="/images/website/hero.jpg"
                :alt="t('Aerial view of boats anchored in clear emerald water')"
                width="2048"
                height="1152"
                fetchpriority="high"
                decoding="async"
            />
        </picture>
        <div class="hero__overlay" aria-hidden="true"></div>

        <div class="container hero__inner">
            <div class="hero__card">
                <span class="eyebrow-pill">
                    <span class="dot" aria-hidden="true"></span>
                    {{ t('Boat tours with heart') }}
                </span>
                <h1 class="hero__title" id="heroTitle">
                    <EmphasisText
                        :text="t('Find your <em>experience</em> on the water')"
                    />
                </h1>
                <p class="hero__text">
                    {{
                        t(
                            'Boat experiences in the La Maddalena Archipelago – the Caribbean of Europe. Handpicked trips and transparent prices.',
                        )
                    }}
                </p>

                <form
                    class="search-form"
                    :aria-label="t('Search boat experiences')"
                    @submit.prevent="submitSearch"
                >
                    <div class="search-field search-field--date">
                        <label for="searchDate">{{ t('When') }}</label>
                        <div class="search-field__control">
                            <input
                                id="searchDate"
                                v-model="date"
                                type="text"
                                name="date"
                                :placeholder="t('Select a date')"
                                data-provider="flatpickr"
                                data-date-format="j M Y"
                                autocomplete="off"
                                :aria-invalid="error ? 'true' : undefined"
                            />
                            <i
                                class="icon-calendar search-field__icon"
                                aria-hidden="true"
                            ></i>
                        </div>
                    </div>
                    <div class="search-field">
                        <label for="searchGuests">{{ t('Guests') }}</label>
                        <input
                            id="searchGuests"
                            v-model.number="guests"
                            type="number"
                            name="guests"
                            min="1"
                            max="12"
                            inputmode="numeric"
                        />
                    </div>
                    <p v-if="error" class="search-error" role="alert">
                        {{ error }}
                    </p>
                    <button class="btn btn-gold search-submit" type="submit">
                        <i class="icon-search" aria-hidden="true"></i>
                        {{ t('Find an Experience') }}
                    </button>
                </form>
            </div>
        </div>

        <a
            class="hero__scroll"
            href="#about"
            :aria-label="t('Scroll to About MOLOFY')"
        >
            <span></span>
        </a>
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.page-main:has(.hero) {
    padding-top: 0;
}

/* ---------- Hero ---------- */
.hero {
    position: relative;
    display: flex;
    align-items: center;
    min-height: max(720px, 100svh);
    padding: calc(#{$top-h} + 48px) 0 140px;
    overflow: hidden;
    color: $white;
    isolation: isolate;

    @media (max-width: $tablet-lg) {
        min-height: auto;
        padding-bottom: 130px;
    }
}

.hero__media {
    display: block;
    position: absolute;
    inset: 0;
    z-index: -2;

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: 60% 50%;
        animation: heroZoom 18s $ease both;
    }
}

@keyframes heroZoom {
    from {
        transform: scale(1.12);
    }

    to {
        transform: scale(1);
    }
}

.hero__overlay {
    position: absolute;
    inset: 0;
    z-index: -1;
    background:
        linear-gradient(
            90deg,
            rgba($navy-950, 0.78) 0%,
            rgba($navy-950, 0.45) 42%,
            rgba($navy-950, 0.05) 75%
        ),
        linear-gradient(0deg, rgba($navy-950, 0.55) 0%, transparent 35%);

    @media (max-width: $tablet-lg) {
        background: linear-gradient(
            180deg,
            rgba($navy-950, 0.55),
            rgba($navy-950, 0.7)
        );
    }
}

.hero__inner {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 40px;

    @media (max-width: $tablet-lg) {
        flex-direction: column;
        align-items: flex-start;
    }
}

.hero__card {
    width: min(100%, 560px);
    padding: 40px 40px 36px;
    border: 1px solid rgba($white, 0.14);
    border-radius: 18px;
    background: linear-gradient(
        160deg,
        rgba($navy-700, 0.72),
        rgba($navy-900, 0.78)
    );
    backdrop-filter: blur(14px) saturate(130%);
    -webkit-backdrop-filter: blur(14px) saturate(130%);
    box-shadow: 0 24px 48px -24px rgba($navy-950, 0.55);
    animation: rise 1s 0.15s $ease both;

    @media (max-width: $tablet-md) {
        padding: 28px 22px 24px;
    }
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(30px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

.eyebrow-pill {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 7px 14px;
    border: 1px solid rgba($gold, 0.45);
    border-radius: 999px;
    background: rgba($gold, 0.08);
    color: $gold-300;
    font-size: $text-sm;
    font-weight: 600;
    letter-spacing: 3px;
    text-transform: uppercase;

    .dot {
        width: 7px;
        height: 7px;
        background: $gold;
        box-shadow: 0 0 0 4px rgba($gold, 0.25);
        animation: pulse 2.4s ease-in-out infinite;
    }
}

@keyframes pulse {
    50% {
        box-shadow: 0 0 0 7px rgba($gold, 0);
    }
}

.hero__title {
    margin: 22px 0 16px;
    font-family: $font-heading;
    font-weight: 700;
    font-size: $text-hero;
    line-height: 1.06;
    letter-spacing: -0.5px;
    color: $white;

    @media (max-width: $tablet-md) {
        font-size: $text-hero-sm;
    }

    em {
        color: $gold;
        font-style: italic;
        font-weight: 600;
    }
}

.hero__text {
    margin-bottom: 28px;
    color: rgba($white, 0.82);
    font-size: $text-lead;
    font-weight: 400;
}

.search-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1px;
    overflow: hidden;
    border-radius: $radius;
    background: rgba($navy, 0.12);
    box-shadow: 0 20px 40px -20px rgba($black, 0.5);
}

.search-field {
    display: flex;
    flex-direction: column;
    padding: 12px 16px 10px;
    background: $white;
    transition: background-color 0.2s;

    &:focus-within {
        background: $cream-100;
    }

    label {
        font-size: $text-sm;
        font-weight: 600;
        letter-spacing: 2.5px;
        text-transform: uppercase;
        color: $gold-600;
    }

    input {
        width: 100%;
        padding: 4px 0 2px;
        border: 0;
        background: transparent;
        color: $ink;
        font-size: $text-body;
        font-weight: 500;
        outline: none;

        &[aria-invalid='true'] {
            color: $danger;
        }

        &::placeholder {
            color: $muted;
            font-weight: 400;
        }
    }
}

.search-field__control {
    display: flex;
    align-items: center;
    gap: 8px;
}

.search-field__icon {
    flex-shrink: 0;
    color: $gold-600;
    font-size: $text-icon;
    pointer-events: none;
}

.search-submit {
    grid-column: 1 / -1;
    border-radius: 0;
    padding: 18px 24px;
}

.search-error {
    grid-column: 1 / -1;
    margin: 0;
    padding: 10px 16px;
    background: $danger-soft;
    color: $danger;
    font-size: $text-sm;
}

.hero__scroll {
    position: absolute;
    left: 50%;
    bottom: 96px;
    width: 26px;
    height: 42px;
    border: 1.5px solid rgba($white, 0.55);
    border-radius: 14px;
    transform: translateX(-50%);

    @media (max-width: $tablet-lg) {
        display: none;
    }

    span {
        position: absolute;
        top: 8px;
        left: 50%;
        width: 3px;
        height: 8px;
        margin-left: -1.5px;
        border-radius: 2px;
        background: $gold;
        animation: scrollDot 1.8s ease-in-out infinite;
    }
}

@keyframes scrollDot {
    0% {
        opacity: 0;
        transform: translateY(0);
    }

    30% {
        opacity: 1;
    }

    100% {
        opacity: 0;
        transform: translateY(14px);
    }
}
</style>
