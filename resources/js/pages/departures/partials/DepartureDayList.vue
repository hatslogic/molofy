<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useTranslations } from '@/composables/useTranslations';
import { show as departuresShow } from '@/routes/departures';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { DepartureDayListProps } from '@/types/departures';
import { formatDepartureDate } from '@/lib/departureFormat';
import { departureStatusMeta } from '@/lib/departureStatus';

defineProps<DepartureDayListProps>();

const { t, locale } = useTranslations();
</script>

<template>
    <div class="card rounded-3 mb-3">
        <div class="card-header border-0 pb-0">
            <h5 class="card-title departure-title mb-0">
                {{
                    t('Departures · :date', {
                        date: formatDepartureDate(date, locale),
                    })
                }}
            </h5>
        </div>

        <div class="card-body">
            <p v-if="departures.length === 0" class="text-muted mb-0">
                {{ t('No departures on this day.') }}
            </p>

            <div
                v-for="departure in departures"
                :key="departure.id"
                class="d-flex align-items-center justify-content-between gap-3 border rounded-3 p-3 mb-2"
            >
                <div class="min-w-0">
                    <div class="fw-semibold">
                        {{ departure.experience_title }}
                    </div>
                    <div class="text-muted fs-xs">
                        {{ departure.start_time }} – {{ departure.end_time }} ·
                        {{ departure.boat_name }}
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3 flex-shrink-0">
                    <div class="text-end">
                        <div class="fs-sm">
                            {{
                                t('{count} remaining', {
                                    count: departure.remaining,
                                })
                            }}
                        </div>
                        <span
                            class="badge rounded-pill"
                            :class="`bg-${departureStatusMeta[departure.status].variant}-subtle text-${departureStatusMeta[departure.status].variant}`"
                        >
                            {{ t(departureStatusMeta[departure.status].label) }}
                        </span>
                    </div>

                    <Link
                        :href="departuresShow.url(departure.id)"
                        class="btn btn-light btn-icon departure-view-button"
                        :aria-label="t('View departure')"
                        :title="t('View departure')"
                    >
                        <Icon icon="eye-line" />
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
