<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { home } from '@/routes';
import { index as boatsIndex } from '@/routes/boats';
import type { WebsiteBoatShowPageProps } from '@/types';
import BoatBookingCard from '@/website/components/BoatBookingCard.vue';
import BoatDetailGallery from '@/website/components/BoatDetailGallery.vue';
import BoatDetailMain from '@/website/components/BoatDetailMain.vue';
import BoatMobileBookBar from '@/website/components/BoatMobileBookBar.vue';
import BoatRelatedSection from '@/website/components/BoatRelatedSection.vue';
import Breadcrumbs from '@/website/components/Breadcrumbs.vue';
import { getBoatDetail, getRelatedBoats } from '@/website/data/boats';

const props = defineProps<WebsiteBoatShowPageProps>();

const boat = computed(() => getBoatDetail(props.experience.slug));
const relatedBoats = computed(() =>
    boat.value ? getRelatedBoats(boat.value.id) : [],
);

const crumbs = computed(() => [
    { label: 'Home', href: home.url() },
    { label: 'Our boats', href: boatsIndex.url() },
    { label: boat.value?.name ?? props.experience.title },
]);

const bookingCard = ref<InstanceType<typeof BoatBookingCard> | null>(null);
const bookCardEl = ref<HTMLElement | null>(null);

watch(
    bookingCard,
    (card) => {
        bookCardEl.value = card?.rootEl ?? null;
    },
    { immediate: true, flush: 'post' },
);
</script>

<template>
    <div v-if="boat" class="boat-details-page">
        <Head :title="boat.name" />

        <div class="container">
            <Breadcrumbs :items="crumbs" />
        </div>

        <div class="details">
            <BoatDetailGallery :images="boat.gallery" :name="boat.name" />

            <div class="container detail-layout">
                <BoatDetailMain :boat="boat" />

                <aside class="detail-aside">
                    <BoatBookingCard ref="bookingCard" :boat="boat" />
                </aside>
            </div>
        </div>

        <BoatRelatedSection :boats="relatedBoats" />

        <BoatMobileBookBar
            :price="boat.priceAdult"
            :boat-slug="boat.slug"
            :target="bookCardEl"
        />
    </div>

    <div v-else class="container py-5">
        <Head :title="experience.title" />
        <h1>{{ experience.title }}</h1>
        <p>{{ experience.description }}</p>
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
