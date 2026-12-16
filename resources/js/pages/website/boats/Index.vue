<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { home } from '@/routes';
import type { WebsiteBoatIndexPageProps } from '@/types';
import BoatsListSection from '@/website/components/BoatsListSection.vue';
import Breadcrumbs from '@/website/components/Breadcrumbs.vue';

const props = defineProps<WebsiteBoatIndexPageProps>();

const crumbs = computed(() => [
    { label: 'Home', href: home.url() },
    { label: 'Our boats' },
]);
</script>

<template>
    <div>
        <Head title="Our boats" />

        <div class="container">
            <Breadcrumbs :items="crumbs" />
        </div>

        <BoatsListSection :boats="props.experiences" :filters="props.filters" />
    </div>
</template>
