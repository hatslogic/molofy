<script setup lang="ts">
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { formatDepartureDate } from '@/lib/departureFormat';
import { departureStatusMeta } from '@/lib/departureStatus';
import type { DepartureSummaryProps } from '@/types/departures';

const props = defineProps<DepartureSummaryProps>();

const { t, locale } = useTranslations();

const status = computed(() => departureStatusMeta[props.departure.status]);

const notBoarded = computed(
    () => props.departure.booked - props.departure.checked_in,
);

const boardingProgress = computed(() =>
    props.departure.booked === 0
        ? 0
        : Math.round(
              (props.departure.checked_in / props.departure.booked) * 100,
          ),
);

const information = computed(() => [
    { label: t('Boat'), value: props.departure.boat_name },
    {
        label: t('Boat capacity'),
        value: t('{count} guests', { count: props.departure.boat_capacity }),
    },
    {
        label: t('Online space limit'),
        value: t('{count} places', { count: props.departure.seat_limit }),
    },
    { label: t('Operator / Provider'), value: props.departure.operator },
    {
        label: t('Departure date'),
        value: formatDepartureDate(props.departure.date, locale.value),
    },
]);

const boarding = computed(() => [
    { label: t('Sold seats'), value: String(props.departure.booked) },
    {
        label: t('Checked-in guests'),
        value: String(props.departure.checked_in),
    },
    { label: t('Not yet boarded'), value: String(notBoarded.value) },
    { label: t('Boarding progress'), value: `${boardingProgress.value}%` },
]);
</script>

<template>
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card rounded-3 h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title departure-title mb-0">
                        {{ t('Departure information') }}
                    </h5>
                </div>
                <div class="card-body">
                    <dl class="row fs-sm mb-0">
                        <template v-for="row in information" :key="row.label">
                            <dt class="col-6 fw-normal text-muted mb-2">
                                {{ row.label }}
                            </dt>
                            <dd class="col-6 fw-semibold text-end mb-2">
                                {{ row.value }}
                            </dd>
                        </template>
                        <dt class="col-6 fw-normal text-muted mb-0">
                            {{ t('Departure status') }}
                        </dt>
                        <dd class="col-6 text-end mb-0">
                            <span
                                class="badge rounded-pill"
                                :class="`bg-${status.variant}-subtle text-${status.variant}`"
                            >
                                {{ t(status.label) }}
                            </span>
                        </dd>
                        <template v-if="departure.closure_reason">
                            <dt class="col-6 fw-normal text-muted mt-2 mb-0">
                                {{ t('Closure reason') }}
                            </dt>
                            <dd
                                class="col-6 fw-semibold text-end text-break mt-2 mb-0"
                            >
                                {{ departure.closure_reason }}
                            </dd>
                        </template>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card rounded-3 h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title departure-title mb-0">
                        {{ t('Boarding status') }}
                    </h5>
                </div>
                <div class="card-body">
                    <dl class="row fs-sm mb-3">
                        <template v-for="row in boarding" :key="row.label">
                            <dt class="col-6 fw-normal text-muted mb-2">
                                {{ row.label }}
                            </dt>
                            <dd class="col-6 fw-semibold text-end mb-2">
                                {{ row.value }}
                            </dd>
                        </template>
                    </dl>
                    <p class="text-muted fs-xs mb-0">
                        {{
                            t(
                                'A separate passenger list is not included in this view.',
                            )
                        }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
