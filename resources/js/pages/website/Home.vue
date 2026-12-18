<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useTranslations } from '@/composables/useTranslations';
import type { WebsiteHomePageProps } from '@/types/website';
import AboutSection from '@/website/components/AboutSection.vue';
import ContactSection from '@/website/components/ContactSection.vue';
import FeaturedBoatsSection from '@/website/components/FeaturedBoatsSection.vue';
import GallerySection from '@/website/components/GallerySection.vue';
import HeroSection from '@/website/components/HeroSection.vue';
import TrustStrip from '@/website/components/TrustStrip.vue';
import WhySection from '@/website/components/WhySection.vue';

const props = withDefaults(defineProps<WebsiteHomePageProps>(), {
    depositPercentage: 10,
    galleryItems: () => [],
});

const { t } = useTranslations();
</script>

<template>
    <div>
        <Head :title="t('Find your experience on the water')" />

        <HeroSection />
        <TrustStrip :deposit-percentage="props.depositPercentage" />
        <AboutSection :deposit-percentage="props.depositPercentage" />
        <FeaturedBoatsSection :boats="props.experiences" />
        <GallerySection :items="props.galleryItems" />
        <WhySection :deposit-percentage="props.depositPercentage" />
        <ContactSection />
    </div>
</template>
