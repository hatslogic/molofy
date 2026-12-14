<script setup lang="ts">
import BoatGrid from './BoatGrid.vue';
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

            <BoatGrid :boats="featuredBoats" />
        </div>
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.boats {
    background: linear-gradient(180deg, $cream 0%, $cream-200 100%);
}
</style>
