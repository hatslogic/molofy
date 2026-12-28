<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { home } from '@/routes';
import { index as boatsIndex } from '@/routes/boats';
import type { WebsiteBoatShowPageProps } from '@/types';
import BoatBookingCard from '@/website/components/BoatBookingCard.vue';
import BoatDetailGallery from '@/website/components/BoatDetailGallery.vue';
import BoatDetailMain from '@/website/components/BoatDetailMain.vue';
import BoatMobileBookBar from '@/website/components/BoatMobileBookBar.vue';
import BoatRelatedSection from '@/website/components/BoatRelatedSection.vue';
import Breadcrumbs from '@/website/components/Breadcrumbs.vue';
import { firstAvailableDate, toISODate } from '@/website/utils/availability';
import { pricesForDate } from '@/website/utils/bookingPrice';

const props = defineProps<WebsiteBoatShowPageProps>();

const { t } = useTranslations();

const boat = computed(() => props.experience);
const selectedDate = ref<string | null>(
    toISODate(
        firstAvailableDate(props.availability, props.experience.capacity),
    ),
);
const bookingCard = ref<InstanceType<typeof BoatBookingCard> | null>(null);
const bookCardEl = ref<HTMLElement | null>(null);

const crumbs = computed(() => [
    { label: 'Home', href: home.url() },
    { label: 'Our Boats', href: boatsIndex.url() },
    { label: boat.value.name },
]);

const pricedBoat = computed(() => {
    const prices = pricesForDate(
        boat.value,
        props.availability,
        selectedDate.value,
    );

    return {
        ...boat.value,
        priceAdult: prices.adultPrice,
        priceChild: prices.childPrice,
    };
});

watch(
    bookingCard,
    (card) => {
        bookCardEl.value = card?.rootEl ?? null;
    },
    { immediate: true, flush: 'post' },
);
</script>

<template>
    <div class="boat-details-page">
        <Head :title="boat.name" />

        <div class="container">
            <Breadcrumbs :items="crumbs" />
        </div>

        <div class="details">
            <BoatDetailGallery :images="boat.gallery" :name="boat.name" />

            <div class="container detail-layout">
                <BoatDetailMain :boat="pricedBoat" />

                <aside class="detail-aside">
                    <BoatBookingCard
                        ref="bookingCard"
                        v-model:date="selectedDate"
                        :boat="pricedBoat"
                        :availability="availability"
                    />
                </aside>
            </div>
        </div>

        <BoatRelatedSection :boats="related" />

        <BoatMobileBookBar
            :price="pricedBoat.priceAdult"
            :target="bookCardEl"
            @book="bookingCard?.book()"
        />
    </div>
</template>

<style lang="scss">
@use '../../../website/scss/variables' as *;

.detail-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 400px;
    gap: 64px;
    align-items: start;
    padding: 48px 0 40px;

    @media (max-width: $desktop-md) {
        grid-template-columns: minmax(0, 1fr) 360px;
        gap: 44px;
    }

    @media (max-width: $tablet-lg) {
        grid-template-columns: minmax(0, 1fr);
        gap: 8px;
        padding-top: 36px;
    }
}

.detail-aside {
    position: sticky;
    top: 96px;

    @media (max-width: $tablet-lg) {
        position: static;

        .book-card {
            max-width: 640px;
        }
    }
}
</style>
