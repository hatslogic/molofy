<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BCard, BCardBody, BCol, BRow } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import StatCard, { type StatItem } from '@/theme/components/StatCard.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import { experiences, qr } from '@/routes/operator';

const page = usePage();
const { t } = useTranslations();

const userName = computed(() => page.props.auth?.user?.name ?? t('there'));
const isOperator = computed(() =>
    page.props.auth.permissions.includes('Operator Portal Access'),
);
const scanKey = computed(() => page.props.operator?.scan_key ?? null);

const stats = computed<StatItem[]>(() => [
    {
        title: t('Sessions'),
        display: '1',
        icon: 'pulse-line',
        bgClass: 'text-bg-primary',
        change: t('Active'),
        changeType: 'up',
        note: t('Current Device'),
    },
    {
        title: t('Security'),
        display: '2FA',
        icon: 'shield-check-line',
        bgClass: 'text-bg-success',
        change: t('Review'),
        changeType: 'up',
        note: t('In Account Settings'),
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
    <div>
        <Head :title="isOperator ? t('Operator Dashboard') : t('Dashboard')" />

        <template v-if="isOperator">
            <div class="mb-4">
                <h3 class="mb-1">{{ t('Operator Dashboard') }}</h3>
                <p class="text-muted mb-0">
                    <template v-if="scanKey">
                        {{
                            t(
                                'Welcome, {company}. Choose how you want to board guests.',
                                { company: userName },
                            )
                        }}
                    </template>
                    <template v-else>
                        {{ t('Please sign in with your PIN to continue.') }}
                    </template>
                </p>
            </div>

            <BRow v-if="scanKey" class="g-4">
                <BCol cols="12" md="6">
                    <BCard no-body class="h-100 shadow-sm border-0 rounded-4">
                        <BCardBody class="p-4 d-flex flex-column">
                            <div
                                class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 3rem; height: 3rem"
                            >
                                <Icon icon="qr-scan-2-line" />
                            </div>
                            <h4 class="mb-2">{{ t('Read QR') }}</h4>
                            <p class="text-muted flex-grow-1">
                                {{
                                    t(
                                        'Scan a boarding pass QR code to validate the booking and allow guests in.',
                                    )
                                }}
                            </p>
                            <Link
                                :href="qr.url(scanKey)"
                                class="btn btn-primary align-self-start"
                                prefetch
                            >
                                {{ t('Open Scanner') }}
                            </Link>
                        </BCardBody>
                    </BCard>
                </BCol>

                <BCol cols="12" md="6">
                    <BCard no-body class="h-100 shadow-sm border-0 rounded-4">
                        <BCardBody class="p-4 d-flex flex-column">
                            <div
                                class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 3rem; height: 3rem"
                            >
                                <Icon icon="ship-line" />
                            </div>
                            <h4 class="mb-2">{{ t('Experiences List') }}</h4>
                            <p class="text-muted flex-grow-1">
                                {{
                                    t(
                                        'Review departures assigned to you for today or another date.',
                                    )
                                }}
                            </p>
                            <Link
                                :href="experiences.url(scanKey)"
                                class="btn btn-primary align-self-start"
                                prefetch
                            >
                                {{ t('View Experiences') }}
                            </Link>
                        </BCardBody>
                    </BCard>
                </BCol>
            </BRow>
        </template>

        <template v-else>
            <PageBreadcrumb :title="t('Dashboard')" :parent="t('Welcome')" />

            <BCard no-body class="rounded-4 mb-4">
                <BCardBody>
                    <h4 class="mb-1">
                        {{ t('Hello, :name', { name: userName }) }}
                    </h4>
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
    </div>
</template>
