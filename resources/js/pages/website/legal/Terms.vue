<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useTranslations } from '@/composables/useTranslations';

const { t } = useTranslations();
</script>

<template>
    <div class="container py-4">
        <Head :title="t('Terms and Conditions')" />

        <h1>{{ t('Terms and Conditions') }}</h1>
    </div>
</template>
