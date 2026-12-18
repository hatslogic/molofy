<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { home } from '@/routes';
import type { WebsiteBoatIndexPageProps } from '@/types';
import BoatsListSection from '@/website/components/BoatsListSection.vue';
import Breadcrumbs from '@/website/components/Breadcrumbs.vue';

const props = defineProps<WebsiteBoatIndexPageProps>();

const { t } = useTranslations();

const crumbs = computed(() => [
    { label: 'Home', href: home.url() },
    { label: 'Our Boats' },
]);
</script>

<template>
    <div>
        <Head :title="t('Our Boats')" />

        <div class="container">
            <Breadcrumbs :items="crumbs" />
        </div>

        <BoatsListSection :boats="props.experiences" :filters="props.filters" />
    </div>
</template>
