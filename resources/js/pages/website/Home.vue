<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { WebsiteHomePageProps } from '@/types/website';
import AboutSection from '@/website/components/AboutSection.vue';
import ContactSection from '@/website/components/ContactSection.vue';
import FeaturedBoatsSection from '@/website/components/FeaturedBoatsSection.vue';
import GallerySection from '@/website/components/GallerySection.vue';
import HeroSection from '@/website/components/HeroSection.vue';
import TrustStrip from '@/website/components/TrustStrip.vue';
import WhySection from '@/website/components/WhySection.vue';

withDefaults(defineProps<WebsiteHomePageProps>(), {
    depositPercentage: 10,
});
</script>

<template>
    <div>
        <Head title="Find your experience on the water" />

        <HeroSection />
        <TrustStrip :deposit-percentage="depositPercentage" />
        <AboutSection :deposit-percentage="depositPercentage" />
        <FeaturedBoatsSection :boats="experiences" />
        <GallerySection />
        <WhySection :deposit-percentage="depositPercentage" />
        <ContactSection />
    </div>
</template>
