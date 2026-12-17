<script setup lang="ts">
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import type { BookingStatusBadgeProps } from '@/types/booking';

const props = defineProps<BookingStatusBadgeProps>();

const { t } = useTranslations();

const labels = computed<Record<string, string>>(() => ({
    pending_payment: t('Pending'),
    confirmed: t('Confirmed'),
    partially_cancelled: t('Partially cancelled'),
    cancelled: t('Cancelled'),
    expired: t('Expired'),
    payment_unresolved: t('Examination required'),
    paid: t('Paid'),
    pending: t('Pending'),
    failed: t('Failed'),
    refunded: t('Refunded'),
    partially_refunded: t('Partially refunded'),
    refund_pending: t('Refund pending'),
    examination_required: t('Examination required'),
    checked_in: t('Checked in'),
    not_checked_in: t('Did not check in'),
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
