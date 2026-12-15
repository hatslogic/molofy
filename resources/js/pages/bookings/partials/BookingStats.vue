<script setup lang="ts">
import { BCard, BCardBody, BCol, BRow } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { BookingStatsProps } from '@/types/booking';

const props = defineProps<BookingStatsProps>();

const { t } = useTranslations();

const cards = computed(() => [
    {
        key: 'total',
        label: t('Total bookings'),
        icon: 'calendar-event-line',
        tone: 'warning',
        value: props.stats?.total,
    },
    {
        key: 'confirmed',
        label: t('Confirmed'),
        icon: 'check-line',
        tone: 'success',
        value: props.stats?.confirmed,
    },
    {
        key: 'cancelled',
        label: t('Cancelled'),
        icon: 'close-circle-line',
        tone: 'danger',
        value: props.stats?.cancelled,
    },
    {
        key: 'checked_in',
        label: t('Checked in'),
        icon: 'qr-scan-2-line',
        tone: 'success',
        value: props.stats?.checked_in,
    },
    {
        key: 'unresolved',
        label: t('Unresolved payments'),
        icon: 'error-warning-line',
        tone: 'danger',
        value: props.stats?.unresolved,
    },
]);
</script>

<template>
    <BRow class="g-3 mb-3">
        <BCol v-for="card in cards" :key="card.key" sm="6" :lg="true">
            <BCard no-body class="h-100 mb-0">
                <BCardBody class="d-flex align-items-center gap-3">
                    <span
                        class="avatar-title rounded-circle flex-shrink-0"
                        :class="`bg-${card.tone}-subtle text-${card.tone}`"
                        style="width: 2.5rem; height: 2.5rem"
                    >
                        <Icon :icon="card.icon" class="fs-lg" />
                    </span>
                    <div>
                        <div class="text-muted fs-sm">{{ card.label }}</div>
                        <div class="fs-xl fw-bold" :class="`text-${card.tone}`">
                            {{ card.value ?? '—' }}
                        </div>
                    </div>
                </BCardBody>
            </BCard>
        </BCol>
        <BCol sm="6" :lg="true">
            <BCard no-body class="h-100 mb-0">
                <BCardBody>
                    <div class="text-muted fs-sm">{{ t('Search list') }}</div>
                    <div class="fs-base fw-bold">
                        {{
                            filtered
                                ? t('Filtered bookings')
                                : t('All bookings')
                        }}
                    </div>
                </BCardBody>
            </BCard>
        </BCol>
    </BRow>
</template>
