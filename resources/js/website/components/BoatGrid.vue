<script setup lang="ts">
import BoatCard from './BoatCard.vue';
import type { WebsiteExperienceCard } from '@/types';

withDefaults(
    defineProps<{
        boats: WebsiteExperienceCard[];
        book?: boolean;
    }>(),
    {
        book: false,
    },
);
</script>

<template>
    <div class="boat-grid" aria-live="polite">
        <BoatCard
            v-for="boat in boats"
            :key="boat.id"
            :boat="boat"
            :book="book"
        />
    </div>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.boat-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 32px;

    @media (max-width: $tablet-lg) {
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
    }

    @media (max-width: $tablet-md) {
        grid-template-columns: 1fr;
    }
}
</style>
