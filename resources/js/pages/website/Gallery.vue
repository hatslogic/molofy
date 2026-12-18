<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useTranslations } from '@/composables/useTranslations';
import type { WebsiteGalleryPageProps } from '@/types/website';
import GallerySection from '@/website/components/GallerySection.vue';

const props = withDefaults(defineProps<WebsiteGalleryPageProps>(), {
    galleryItems: () => [],
});

const { t } = useTranslations();
</script>

<template>
    <div>
        <Head :title="t('Gallery')" />

        <GallerySection :items="props.galleryItems" />
    </div>
</template>
