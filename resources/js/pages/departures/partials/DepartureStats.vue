<script setup lang="ts">
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { DepartureStatsProps } from '@/types/departures';

const props = defineProps<DepartureStatsProps>();

const { t } = useTranslations();

const stats = computed(() => [
    {
        label: t('Online Space Limit'),
        value: props.departure.seat_limit,
        icon: 'ticket-line',
        variant: 'warning',
    },
    {
        label: t('Assigned Seats'),
        value: props.departure.seat_limit,
        icon: 'equalizer-line',
        variant: 'info',
    },
    {
        label: t('Sold Seats'),
        value: props.departure.booked,
        icon: 'check-line',
        variant: 'success',
    },
    {
        label: t('Remaining Places'),
        value: props.departure.remaining,
        icon: 'calendar-line',
        variant: 'warning',
    },
]);
</script>

<template>
    <div>
        <div class="row g-3 mb-3">
            <div v-for="stat in stats" :key="stat.label" class="col-6 col-xl-3">
                <div
                    class="d-flex align-items-center gap-3 border rounded-3 p-3 h-100"
                >
                    <div class="avatar-md flex-shrink-0">
                        <span
                            class="avatar-title rounded-3"
                            :class="`bg-${stat.variant}-subtle text-${stat.variant}`"
                        >
                            <Icon :icon="stat.icon" class="fs-xl" />
                        </span>
                    </div>
                    <div>
                        <div class="text-muted fs-sm">{{ stat.label }}</div>
                        <h4 class="fw-bold mb-0">{{ stat.value }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 fs-xs">
            <span class="badge rounded-pill bg-success-subtle text-success">
                {{ t('Sold: {count}', { count: departure.booked }) }}
            </span>
            <span class="badge rounded-pill bg-warning-subtle text-warning">
                {{ t('Reserved: {count}', { count: departure.held }) }}
            </span>
            <span class="badge rounded-pill bg-secondary-subtle text-body">
                {{ t('Remaining: {count}', { count: departure.remaining }) }}
            </span>
        </div>
    </div>
</template>
