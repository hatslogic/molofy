<script setup lang="ts">
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import type { BookingStatusBadgeProps } from '@/types/booking';

const props = defineProps<BookingStatusBadgeProps>();

const { t } = useTranslations();

const labels = computed<Record<string, string>>(() => ({
    pending_payment: t('Pending'),
    confirmed: t('Confirmed'),
    partially_cancelled: t('Partially Cancelled'),
    cancelled: t('Cancelled'),
    expired: t('Expired'),
    payment_unresolved: t('Examination Required'),
    paid: t('Paid'),
    pending: t('Pending'),
    failed: t('Failed'),
    refunded: t('Refunded'),
    refunded_weather: t('Refunded (Weather)'),
    partially_refunded: t('Partially Refunded'),
    refund_pending: t('Refund Pending'),
    examination_required: t('Examination Required'),
    checked_in: t('Checked In'),
    not_checked_in: t('Did Not Check In'),
}));

const variants: Record<string, string> = {
    confirmed: 'success',
    paid: 'success',
    checked_in: 'success',
    pending_payment: 'warning',
    pending: 'warning',
    partially_cancelled: 'warning',
    partially_refunded: 'warning',
    refund_pending: 'warning',
    payment_unresolved: 'warning',
    examination_required: 'warning',
    cancelled: 'danger',
    failed: 'danger',
    expired: 'secondary',
    refunded: 'info',
    refunded_weather: 'warning',
    not_checked_in: 'secondary',
};

const variant = computed(() => variants[props.status] ?? 'secondary');
</script>

<template>
    <span
        v-if="status !== 'none'"
        class="badge badge-label"
        :class="`bg-${variant}-subtle text-${variant}`"
    >
        {{ labels[status] ?? status }}
    </span>
    <span v-else class="text-muted">—</span>
</template>
