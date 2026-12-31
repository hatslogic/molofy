<script setup lang="ts">
import { BCol, BRow } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useBookingFormat } from '@/composables/bookings/useBookingFormat';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { DashboardStatsProps } from '@/types/dashboard';

const props = defineProps<DashboardStatsProps>();

const { t } = useTranslations();
const { formatMoney } = useBookingFormat();

/**
 * Format an overview amount in the overview currency.
 */
const money = (amount: number): string =>
    formatMoney(amount, props.overview?.currency ?? 'EUR');

const cards = computed(() => {
    const overview = props.overview;

    return [
        {
            label: t('Total Bookings'),
            value: overview?.bookings,
            icon: 'ticket-line',
            tone: 'warning',
        },
        {
            label: t('Total Booking Value'),
            value: overview && money(overview.total_value),
            icon: 'bank-card-line',
            tone: 'info',
        },
        {
            label: t('Down Payments Received'),
            value: overview && money(overview.deposits),
            icon: 'wallet-3-line',
            tone: 'success',
            highlight: true,
        },
        {
            label: t('Refunds'),
            value: overview && money(overview.refunds),
            icon: 'arrow-go-back-line',
            tone: 'danger',
            note:
                overview &&
                t('{count} refunded bookings', { count: overview.refunded }),
        },
        {
            label: t('Amount Outstanding To Operator'),
            value: overview && money(overview.outstanding),
            icon: 'money-euro-circle-line',
            tone: 'secondary',
        },
        {
            label: t('Cancelled Bookings'),
            value: overview?.cancelled,
            icon: 'calendar-close-line',
            tone: 'danger',
            note:
                overview &&
                t('{count} refunds shown separately', {
                    count: overview.refunded,
                }),
        },
    ];
});
</script>

<template>
    <BRow class="g-3">
        <BCol v-for="card in cards" :key="card.label" cols="12" md="6" xl="4">
            <div
                class="d-flex align-items-start gap-3 border rounded-3 p-3 h-100"
            >
                <div class="avatar-md flex-shrink-0">
                    <span
                        class="avatar-title rounded-3"
                        :class="`bg-${card.tone}-subtle text-${card.tone}`"
                    >
                        <Icon :icon="card.icon" class="fs-xl" />
                    </span>
                </div>
                <div>
                    <div class="text-muted fs-sm">{{ card.label }}</div>
                    <h4
                        class="fw-bold mb-0"
                        :class="{ 'text-success': card.highlight }"
                    >
                        {{ card.value ?? '—' }}
                    </h4>
                    <div v-if="card.note" class="text-muted fs-xs">
                        {{ card.note }}
                    </div>
                </div>
            </div>
        </BCol>
    </BRow>
</template>
