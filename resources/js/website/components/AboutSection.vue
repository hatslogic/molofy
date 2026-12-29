<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { index as boatsIndex } from '@/routes/boats';
import {
    aboutChecks as rawAboutChecks,
    aboutStats,
    depositParams,
} from '@/website/data/home';
import EmphasisText from './EmphasisText.vue';

const props = withDefaults(
    defineProps<{
        depositPercentage?: number;
    }>(),
    {
        depositPercentage: 10,
    },
);

const { t } = useTranslations();

const deposit = computed(() => depositParams(props.depositPercentage));

const aboutChecks = computed(() =>
    rawAboutChecks.map((item) => t(item, deposit.value)),
);

const stats = computed(() =>
    aboutStats.map((stat) => ({
        ...stat,
        label: t(stat.label),
    })),
);
</script>

<template>
    <section class="section about" id="about" aria-labelledby="aboutTitle">
        <div class="container about__grid">
            <div class="about__media">
                <img
                    class="about__img-main"
                    src="/images/website/gallery-deck-view.jpg"
                    :alt="
                        t(
                            'Wooden boat deck looking out to blue water and green hills',
                        )
                    "
                    loading="lazy"
                    width="1050"
                    height="1400"
                />
                <img
                    class="about__img-small"
                    src="/images/website/about-detail.jpg"
                    :alt="t('A sailing boat seen through Mediterranean pines')"
                    loading="lazy"
                    width="1000"
                    height="667"
                />
                <div class="about__badge">
                    <strong>60+</strong>
                    <span>{{ t('islands and islets to discover') }}</span>
                </div>
            </div>

            <div class="about__content">
                <span class="eyebrow">{{ t('About MOLOFY') }}</span>
                <h2 class="section-title" id="aboutTitle">
                    <EmphasisText
                        :text="
                            t(
                                'Boat tours with heart in the <em>Caribbean of Europe</em>',
                            )
                        "
                    />
                </h2>
                <p class="lead">
                    {{
                        t(
                            'MOLOFY brings you closer to the La Maddalena Archipelago – pink granite, white beaches and water so clear it barely looks real.',
                        )
                    }}
                </p>
                <p>
                    {{
                        t(
                            'We work with a small circle of local skippers and boat owners. That means you can book your day on the water with confidence – from relaxed day trips with lunch and drinks on board to sailing days and private yacht charters.',
                        )
                    }}
                </p>

                <ul class="check-list">
                    <li v-for="item in aboutChecks" :key="item">
                        <i class="icon-check" aria-hidden="true"></i>
                        {{ item }}
                    </li>
                </ul>

                <div class="about__stats">
                    <div v-for="stat in stats" :key="stat.label">
                        <strong>{{ stat.value }}</strong>
                        <span>{{ stat.label }}</span>
                    </div>
                </div>

                <Link :href="boatsIndex()" class="btn btn-navy">
                    {{ t('Discover Our Boats') }}
                    <i class="icon-arrow-right" aria-hidden="true"></i>
                </Link>
            </div>
        </div>
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.about__grid {
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    gap: 90px;
    align-items: center;

    @media (max-width: $desktop-md) {
        gap: 60px;
    }

    @media (max-width: $tablet-lg) {
        grid-template-columns: 1fr;
        gap: 56px;
    }
}

.about__media {
    position: relative;
    padding: 0 70px 80px 0;

    @media (max-width: $tablet-lg) {
        max-width: 620px;
    }

    @media (max-width: $tablet-md) {
        padding: 0 40px 60px 0;
    }

    &::before {
        content: '';
        position: absolute;
        top: -24px;
        left: -24px;
        width: 140px;
        height: 140px;
        z-index: -1;
        background-image: radial-gradient($gold-300 1.5px, transparent 1.5px);
        background-size: 14px 14px;
        opacity: 0.6;
    }
}

.about__img-main {
    width: 100%;
    aspect-ratio: 4 / 4.4;
    object-fit: cover;
    border-radius: 18px;
    box-shadow: $shadow;
}

.about__img-small {
    position: absolute;
    right: 0;
    bottom: 0;
    width: 52%;
    aspect-ratio: 1 / 1;
    object-fit: cover;
    border: 8px solid $cream;
    border-radius: 18px;
    box-shadow: $shadow;
}

.about__badge {
    position: absolute;
    left: -24px;
    bottom: 120px;
    display: flex;
    flex-direction: column;
    padding: 20px 24px;
    border-radius: $radius;
    background: $navy;
    color: rgba($white, 0.8);
    font-size: $text-sm;
    box-shadow: 0 24px 48px -24px rgba($navy-950, 0.55);

    @media (max-width: $tablet-md) {
        left: -8px;
        bottom: 90px;
        padding: 14px 18px;
    }

    strong {
        font-family: $font-body;
        font-weight: 600;
        font-size: $text-title-lg;
        line-height: 1;
        color: $gold;

        @media (max-width: $tablet-md) {
            font-size: $text-title-md;
        }
    }
}

.check-list {
    display: grid;
    gap: 12px;
    margin: 24px 0 32px;
    list-style: none;

    li {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        color: $ink;
    }

    [class^='icon-'] {
        margin-top: 1px;
        width: 22px;
        height: 22px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: $gold;
        color: $navy;
        font-size: $text-sm;
    }
}

.about__stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 36px;
    padding: 24px 0;
    border-block: 1px solid $line;

    @media (max-width: $mobile-md) {
        gap: 8px;
    }

    div {
        display: flex;
        flex-direction: column;
    }

    strong {
        font-family: $font-body;
        font-weight: 600;
        font-size: $text-title-lg;
        line-height: 1.1;
        color: $navy;

        @media (max-width: $tablet-md) {
            font-size: $text-title-md;
        }
    }

    span {
        font-size: $text-sm;
        color: $muted;
    }
}

.about__content p + p {
    margin-top: 16px;
}
</style>
