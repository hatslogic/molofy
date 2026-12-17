<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { show as boatShow } from '@/routes/boats';
import { create as bookingCreate } from '@/routes/booking';
import type { WebsiteExperienceCard } from '@/types';

const props = withDefaults(
    defineProps<{
        boat: WebsiteExperienceCard;
        book?: boolean;
    }>(),
    {
        book: false,
    },
);

const { t } = useTranslations();

const href = computed(() =>
    props.book
        ? bookingCreate.url({ query: { boat: props.boat.slug } })
        : boatShow.url(props.boat.slug),
);

const actionLabel = computed(() =>
    props.book ? t('Book Now') : t('View Details'),
);
</script>

<template>
    <article class="boat-card">
        <Link :href="href" class="boat-card__media">
            <img :src="boat.image" :alt="boat.title" loading="lazy" />
        </Link>

        <div class="boat-card__body">
            <p class="boat-card__loc">
                <i class="icon-map-pin" aria-hidden="true"></i>
                {{ boat.location }}
            </p>

            <h3 class="boat-card__title">
                <Link :href="href">{{ boat.title }}</Link>
            </h3>

            <p class="boat-card__desc">{{ boat.description }}</p>

            <ul class="boat-card__meta">
                <li>
                    <i class="icon-clock" aria-hidden="true"></i>
                    {{ boat.duration }}
                </li>
                <li>
                    <i class="icon-users" aria-hidden="true"></i>
                    {{ boat.capacity }}
                </li>
                <li>
                    <i
                        :class="`icon-${boat.vesselIcon ?? 'ship'}`"
                        aria-hidden="true"
                    ></i>
                    {{ boat.vessel }}
                </li>
            </ul>

            <div class="boat-card__foot">
                <p class="price">
                    <strong>{{ boat.priceFrom }}</strong>
                    <span class="price__unit">{{ t('/ Per Person') }}</span>
                </p>
                <Link :href="href" class="btn-outline btn-sm">
                    {{ actionLabel }}
                    <i class="icon icon-arrow-right" aria-hidden="true"></i>
                </Link>
            </div>
        </div>
    </article>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.boat-card {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: $white;
    border: 1px solid $line;
    border-radius: 18px;
    box-shadow: 0 8px 20px -16px rgba($navy, 0.25);
    transition:
        transform 0.4s $ease,
        box-shadow 0.4s $ease,
        border-color 0.4s;

    &:hover {
        transform: translateY(-6px);
        box-shadow: $shadow;
        border-color: $line-strong;
    }
}

.boat-card__media {
    position: relative;
    display: block;
    aspect-ratio: 4 / 3;
    overflow: hidden;

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.9s $ease;
    }

    &::after {
        content: '';
        position: absolute;
        inset: 50% 0 0;
        background: linear-gradient(180deg, transparent, rgba($navy-950, 0.35));
        pointer-events: none;
    }

    .chip {
        position: absolute;
        z-index: 1;
        top: 16px;
        right: 16px;
    }
}

.boat-card:hover .boat-card__media img {
    transform: scale(1.06);
}

.boat-card__body {
    display: flex;
    flex: 1;
    flex-direction: column;
    padding: 24px 26px 26px;

    @media (max-width: $mobile-md) {
        padding: 20px;
    }
}

.boat-card__loc {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 8px;
    font-size: $text-sm;
    font-weight: 500;
    letter-spacing: 0.5px;
    color: $gold-600;
}

.boat-card__title {
    font-family: $font-body;
    font-weight: 700;
    font-size: $text-title-sm;
    margin-bottom: 10px;
    color: $ink;

    a {
        background: linear-gradient(currentColor, currentColor) 0 100% / 0 1px
            no-repeat;
        transition: background-size 0.35s $ease;

        &:hover {
            background-size: 100% 1px;
        }
    }
}

.boat-card__desc {
    font-size: $text-body;
    color: $muted;
    margin-bottom: 18px;
}

.boat-card__meta {
    display: grid;
    gap: 8px;
    margin-bottom: 20px;
    padding: 16px 0 0;
    border-top: 1px dashed $line;
    list-style: none;
    font-size: $text-sm;
    color: $ink;

    li {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    [class^='icon-'] {
        color: $gold-600;
    }
}

.boat-card__foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: auto;

    @media (max-width: $mobile-md) {
        flex-wrap: wrap;
    }
}

.price {
    display: flex;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 6px;
    margin: 0;

    strong {
        font-family: $font-body;
        font-weight: 700;
        font-size: $text-title-md;
        line-height: 1;
        color: $ink;
    }
}

.price__from,
.price__unit {
    font-size: $text-sm;
    color: $muted;
}
</style>
