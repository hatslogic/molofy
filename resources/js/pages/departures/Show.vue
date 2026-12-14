<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BCard, BCardBody, BCardHeader } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useDepartureBookingFilters } from '@/composables/departures/useDepartureBookingFilters';
import { useTranslations } from '@/composables/useTranslations';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import { index as departuresIndex } from '@/routes/departures';
import DepartureActions from './partials/DepartureActions.vue';
import DepartureBookingTable from './partials/DepartureBookingTable.vue';
import DepartureStats from './partials/DepartureStats.vue';
import DepartureSummary from './partials/DepartureSummary.vue';
import type { DepartureShowPageProps } from '@/types/departures';
import { formatDepartureTime } from '@/lib/departureFormat';
import './departures.css';

const props = defineProps<DepartureShowPageProps>();

const { t, locale } = useTranslations();

const { changeSearch, changePage } = useDepartureBookingFilters(
    () => props.departure.id,
    () => props.filters,
);

const subtitle = computed(
    () =>
        `${props.departure.experience_title} · ${formatDepartureTime(props.departure.start_time, locale.value)} – ${formatDepartureTime(props.departure.end_time, locale.value)}`,
);

const backUrl = computed(() =>
    departuresIndex.url({
        query: {
            boat: props.departure.boat_id,
            experience: props.departure.experience_id,
            month: props.departure.date.slice(0, 7),
            view: 'list',
        },
    }),
);
</script>

<template>
    <div class="departures-page">
        <PageBreadcrumb
            :title="t('Departure details')"
            :subtitle="subtitle"
            :parent="t('Departures & Availability')"
            :parent-url="departuresIndex.url()"
        />

        <BCard no-body class="rounded-3">
            <BCardHeader
                class="border-light d-flex align-items-center justify-content-between gap-2"
            >
                <div>
                    <h5 class="card-title departure-title mb-1">
                        {{ t('Departure details') }}
                    </h5>
                    <p class="text-muted fs-sm mb-0">{{ subtitle }}</p>
                </div>

                <Link :href="backUrl" class="btn btn-light flex-shrink-0">
                    {{ t('Back to list') }}
                </Link>
            </BCardHeader>

            <BCardBody>
                <DepartureStats :departure="departure" class="mb-3" />
                <DepartureSummary :departure="departure" />
                <hr />
                <DepartureActions :departure="departure" />
            </BCardBody>
        </BCard>

        <DepartureBookingTable
            :departure="departure"
            :bookings="bookings"
            :search="filters.search"
            @update:search="changeSearch"
            @page-change="changePage"
        />
    </div>
</template>
