<script setup lang="ts">
import type { EventInput } from '@fullcalendar/core';
import { computed, ref } from 'vue';
import { useDepartureFilters } from '@/composables/departures/useDepartureFilters';
import { useTranslations } from '@/composables/useTranslations';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import DhonuCalendar from '@/theme/views/admin/apps/calendar/index.vue';
import DepartureBoatSelector from './partials/DepartureBoatSelector.vue';
import DepartureCalendarLegend from './partials/DepartureCalendarLegend.vue';
import DepartureDayModal from './partials/DepartureDayModal.vue';
import DepartureListTable from './partials/DepartureListTable.vue';
import DepartureToolbar from './partials/DepartureToolbar.vue';
import type {
    DepartureDetail,
    DepartureIndexPageProps,
} from '@/types/departures';
import { departureStatusMeta } from '@/lib/departureStatus';
import { calendarEventClassNames } from '@/theme/views/admin/apps/calendar/components/data';
import './departures.css';

const props = defineProps<DepartureIndexPageProps>();

const { t, locale } = useTranslations();

const {
    selectBoat,
    selectExperience,
    changeMonth,
    changeView,
    changeSearch,
    changePage,
} = useDepartureFilters(() => props.filters);

const selectedDepartureId = ref<number | null>(null);

const selectedBoatName = computed(
    () =>
        props.boats.find((boat) => boat.id === props.filters.boat)?.name ?? '',
);

const selectedDeparture = computed(
    () =>
        props.departures.find(
            (departure) => departure.id === selectedDepartureId.value,
        ) ?? null,
);

/**
 * Build the bar label for a departure: seats left, or the closed/sold out state.
 */
function barLabel(departure: DepartureDetail): string {
    if (departure.status === 'available' || departure.status === 'limited') {
        return t('{count} Free', { count: departure.remaining });
    }

    return t(departureStatusMeta[departure.status].label);
}

const calendarEvents = computed<EventInput[]>(() =>
    props.departures.flatMap((departure) => {
        const tooltip = `${departure.start_time} – ${departure.end_time} · ${departure.experience_title}`;

        return [
            {
                id: `allocated-${departure.id}`,
                title: t('{count} allocated', {
                    count: departure.seat_limit,
                }),
                start: departure.date,
                allDay: true,
                classNames: [calendarEventClassNames.secondary],
                extendedProps: {
                    departureId: departure.id,
                    tooltip,
                    sortOrder: `${departure.start_time}-0`,
                },
            },
            {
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
                    departureId: departure.id,
                    tooltip,
                    sortOrder: `${departure.start_time}-1`,
                },
            },
        ];
    }),
);

/**
 * Open the earliest departure on a calendar day, if the day has any.
 */
function openDate(date: string): void {
    const departure = props.departures.find((item) => item.date === date);

    if (departure) {
        selectedDepartureId.value = departure.id;
    }
}

/**
 * Open the departure whose calendar bar was clicked.
 */
function openEvent(departureId: number): void {
    if (props.departures.some((item) => item.id === departureId)) {
        selectedDepartureId.value = departureId;
    }
}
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
                :selected-date="selectedDeparture?.date ?? ''"
                :locale="locale"
                @date-click="openDate"
                @event-click="openEvent"
                @dates-set="changeMonth"
            />

            <DepartureCalendarLegend />

            <DepartureDayModal
                :departure="selectedDeparture"
                @close="selectedDepartureId = null"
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
