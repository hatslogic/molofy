<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { BCard, BCardBody, BCol, BRow } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import StatCard, { type StatItem } from '@/theme/components/StatCard.vue';

const page = usePage();
const { t } = useTranslations();
const userName = computed(() => page.props.auth?.user?.name ?? t('there'));

const stats = computed<StatItem[]>(() => [
    {
        title: t('Sessions'),
        display: '1',
        icon: 'pulse-line',
        bgClass: 'text-bg-primary',
        change: t('Active'),
        changeType: 'up',
        note: t('Current device'),
    },
    {
        title: t('Security'),
        display: '2FA',
        icon: 'shield-check-line',
        bgClass: 'text-bg-success',
        change: t('Review'),
        changeType: 'up',
        note: t('In account settings'),
    },
    {
        title: t('Profile'),
        display: '100%',
        icon: 'user-line',
        bgClass: 'text-bg-info',
        change: t('Complete'),
        changeType: 'up',
        note: t('Keep details up to date'),
    },
]);
</script>

<template>
    <Head :title="t('Dashboard')" />

    <PageBreadcrumb :title="t('Dashboard')" :parent="t('Welcome')" />

    <BCard no-body class="rounded-4 mb-4">
        <BCardBody>
            <h4 class="mb-1">{{ t('Hello, :name', { name: userName }) }}</h4>
            <p class="text-muted mb-0">
                {{
                    t(
                        'Welcome to your dashboard. Use the sidebar to manage your account.',
                    )
                }}
            </p>
        </BCardBody>
    </BCard>

    <BRow class="g-3">
        <BCol v-for="(item, index) in stats" :key="index" xl="4" md="6">
            <StatCard :item="item" />
        </BCol>
    </BRow>
</template>
