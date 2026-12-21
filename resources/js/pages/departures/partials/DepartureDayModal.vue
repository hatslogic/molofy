<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BButton, BModal } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { show as departuresShow } from '@/routes/departures';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { DepartureDayModalProps } from '@/types/departures';
import {
    formatDepartureDate,
    formatDepartureTime,
} from '@/lib/departureFormat';
import { departureStatusMeta } from '@/lib/departureStatus';
import DepartureActions from './DepartureActions.vue';

const props = defineProps<DepartureDayModalProps>();
const emit = defineEmits<{ close: [] }>();

const { t, locale } = useTranslations();

const open = computed({
    get: () => props.departure !== null,
    set: (value: boolean) => {
        if (!value) {
            emit('close');
        }
    },
});

const status = computed(() =>
    props.departure ? departureStatusMeta[props.departure.status] : null,
);

const stats = computed(() => {
    if (!props.departure) {
        return [];
    }

    return [
        { label: t('Online space limit'), value: props.departure.seat_limit },
        { label: t('Assigned seats'), value: props.departure.seat_limit },
        { label: t('Sold seats'), value: props.departure.booked },
        { label: t('Remaining places'), value: props.departure.remaining },
    ];
});
</script>

<template>
    <BModal v-model="open" size="lg" scrollable centered>
        <template #title>
            <div class="fw-semibold">{{ t('Departures') }}</div>
            <div v-if="departure" class="text-muted fs-base fw-normal">
                {{ formatDepartureDate(departure.date, locale) }} ·
                {{ departure.boat_name }}
            </div>
        </template>

        <template v-if="departure && status">
            <div
                class="d-flex align-items-start justify-content-between gap-3 mb-3"
            >
                <div class="min-w-0">
                    <div class="fw-semibold">
                        {{ departure.experience_title }}
                    </div>
                    <div class="text-muted fs-sm">
                        {{ formatDepartureTime(departure.start_time, locale) }}
                        –
                        {{ formatDepartureTime(departure.end_time, locale) }} ·
                        {{ departure.boat_name }}
                    </div>
                </div>
                <span
                    class="badge rounded-pill flex-shrink-0"
                    :class="`bg-${status.variant}-subtle text-${status.variant}`"
                >
                    {{ t(status.label) }}
                </span>
            </div>

            <div class="mb-3">
                <div
                    v-for="row in stats"
                    :key="row.label"
                    class="d-flex justify-content-between gap-3 py-2 border-bottom"
                >
                    <span class="text-muted">{{ row.label }}</span>
                    <span class="fw-semibold">{{ row.value }}</span>
                </div>
            </div>

            <DepartureActions :key="departure.id" :departure="departure" />
        </template>

        <template #footer>
            <BButton variant="light" @click="open = false">
                {{ t('Close') }}
            </BButton>
            <Link
                v-if="departure"
                :href="departuresShow.url(departure.id)"
                class="btn btn-departure-save"
            >
                <Icon icon="eye-line" class="me-1" />
                {{ t('Show details') }}
            </Link>
        </template>
    </BModal>
</template>
