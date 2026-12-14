<script setup lang="ts">
import type { EventInput } from '@fullcalendar/core';
import { computed } from 'vue';
import { useDepartureFilters } from '@/composables/departures/useDepartureFilters';
import { useTranslations } from '@/composables/useTranslations';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import DhonuCalendar from '@/theme/views/admin/apps/calendar/index.vue';
import DepartureBoatSelector from './partials/DepartureBoatSelector.vue';
import DepartureCalendarLegend from './partials/DepartureCalendarLegend.vue';
import DepartureDayList from './partials/DepartureDayList.vue';
import DepartureListTable from './partials/DepartureListTable.vue';
import DepartureToolbar from './partials/DepartureToolbar.vue';
import type {
    DepartureIndexPageProps,
    DepartureListItem,
} from '@/types/departures';
import { departureStatusMeta } from '@/lib/departureStatus';
import './departures.css';

const props = defineProps<DepartureIndexPageProps>();

const { t, locale } = useTranslations();

const {
    selectedDate,
    selectBoat,
    selectExperience,
    changeMonth,
    changeView,
    changeSearch,
    changePage,
    selectDate,
} = useDepartureFilters(() => props.filters);

const selectedBoatName = computed(
    () =>
        props.boats.find((boat) => boat.id === props.filters.boat)?.name ?? '',
);

const selectedDayDepartures = computed(() =>
    props.departures.filter(
        (departure) => departure.date === selectedDate.value,
    ),
);

/**
 * Build the bar label for a departure: seats left, or the closed/sold out state.
 */
function barLabel(departure: DepartureListItem): string {
    if (departure.status === 'available' || departure.status === 'limited') {
        return t('{count} free', { count: departure.remaining });
    }

    return t(departureStatusMeta[departure.status].label);
}

const calendarEvents = computed<EventInput[]>(() =>
    props.departures.map((departure) => ({
        id: String(departure.id),
        title: barLabel(departure),
        start: departure.date,
        allDay: true,
        classNames: [
            departureStatusMeta[departure.status].barClasses,
            ...(departure.status === 'closed'
                ? ['text-decoration-line-through']
                : []),
        ],
        extendedProps: {
            tooltip: `${departure.start_time} – ${departure.end_time} · ${departure.experience_title}`,
            sortOrder: departure.start_time,
        },
    })),
);
</script>

<template>
    <div class="departures-page">
        <PageBreadcrumb
            :title="t('Departures & Availability')"
            :subtitle="
                t(
                    'Manage seat allocation, departure status, and availability by boat.',
                )
            "
        />

        <DepartureBoatSelector
            :boats="boats"
            :selected-boat-id="filters.boat"
            @select="selectBoat"
        />

        <DepartureToolbar
            :view="filters.view"
            :experiences="experiences"
            :selected-experience-id="filters.experience"
            @update:view="changeView"
            @update:experience="selectExperience"
        />

        <template v-if="filters.view === 'calendar'">
            <DhonuCalendar
                class="departure-calendar mb-3"
                :events="calendarEvents"
                :initial-date="`${filters.month}-01`"
                :selected-date="selectedDate"
                :locale="locale"
                @date-click="selectDate"
                @event-click="selectDate"
                @dates-set="changeMonth"
            />

            <DepartureCalendarLegend />

            <DepartureDayList
                :date="selectedDate"
                :departures="selectedDayDepartures"
            />
        </template>

        <DepartureListTable
            v-else-if="list"
            :list="list"
            :boat-name="selectedBoatName"
            :search="filters.search"
            @update:search="changeSearch"
            @page-change="changePage"
        />
    </div>
</template>

<style scoped>
.departure-calendar :deep(.fc-event) {
    cursor: pointer;
    margin: 1px 4px;
    padding: 1px 6px;
    font-size: 0.6875rem;
    text-align: start;
}

.departure-calendar :deep(.fc-daygrid-day) {
    cursor: pointer;
}

.departure-calendar :deep(.calendar-day-selected) {
    outline: 2px solid var(--bs-primary);
    outline-offset: -2px;
}
</style>
