<script setup lang="ts">
import BoatCard from './BoatCard.vue';
import SectionHead from './SectionHead.vue';
import { featuredBoats } from '@/website/data/home';
</script>

<template>
    <section class="section boats" id="boats" aria-labelledby="boatsTitle">
        <div class="container">
            <SectionHead
                eyebrow="Our boats"
                title-id="boatsTitle"
                title-html="Choose your day <em>on the water</em>"
                text="From full-day island trips to private yacht charters – find the right experience for your day."
            />

            <div class="boat-grid" aria-live="polite">
                <BoatCard
                    v-for="boat in featuredBoats"
                    :key="boat.id"
                    :boat="boat"
                />
            </div>
        </div>
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.boats {
    background: linear-gradient(180deg, $cream 0%, $cream-200 100%);
}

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
