<template>
  <BCard no-body class="mb-0">
    <BCardBody>
      <FullCalendar ref="fullCalendar" :options="calendarOptions" />
    </BCardBody>
  </BCard>
</template>

<script setup lang="ts">
import type { CalendarOptions, DatesSetArg, EventClickArg, EventInput } from '@fullcalendar/core'
import deLocale from '@fullcalendar/core/locales/de'
import itLocale from '@fullcalendar/core/locales/it'
import dayGridPlugin from '@fullcalendar/daygrid'
import interactionPlugin from '@fullcalendar/interaction'
import type { DateClickArg } from '@fullcalendar/interaction'
import FullCalendar from '@fullcalendar/vue3'
import { BCard, BCardBody } from 'bootstrap-vue-next'
import { computed, ref } from 'vue'
import { toDateKey } from '@/lib/departureFormat'

type CalendarProps = {
  /** Events shown in the month grid; `extendedProps.tooltip` sets hover text and `extendedProps.sortOrder` orders same-day events. */
  events: EventInput[]
  /** Date (YYYY-MM-DD) the calendar opens on. */
  initialDate: string
  /** Date (YYYY-MM-DD) highlighted as selected. */
  selectedDate: string
  /** Active locale code, e.g. `de`, `en` or `it`. */
  locale: string
}

type CalendarEmits = {
  'date-click': [date: string]
  'event-click': [date: string]
  'dates-set': [month: string]
}

const props = defineProps<CalendarProps>()
const emit = defineEmits<CalendarEmits>()

const fullCalendar = ref<InstanceType<typeof FullCalendar> | null>(null)

/**
 * Select a clicked day; a day of another month also moves the calendar there.
 */
const dateEvent = (info: DateClickArg) => {
  if (info.dayEl.classList.contains('fc-day-other')) {
    fullCalendar.value?.getApi().gotoDate(info.date)
  }

  emit('date-click', toDateKey(info.date))
}

/**
 * Select the day of a clicked event.
 */
const eventClick = (info: EventClickArg) => {
  emit('event-click', info.event.startStr.slice(0, 10))
}

/**
 * Report the month (YYYY-MM) shown after navigating with the prev/next buttons.
 */
const datesSet = (info: DatesSetArg) => {
  emit('dates-set', toDateKey(info.view.currentStart).slice(0, 7))
}

const calendarOptions = computed<CalendarOptions>(() => ({
  plugins: [dayGridPlugin, interactionPlugin],
  initialView: 'dayGridMonth',
  initialDate: props.initialDate,
  themeSystem: 'bootstrap',
  bootstrapFontAwesome: false,
  locales: [deLocale, itLocale],
  locale: props.locale,
  firstDay: 0,
  handleWindowResize: true,
  eventOrder: 'sortOrder,title',
  fixedWeekCount: false,
  dayMaxEvents: 3,
  headerToolbar: {
    left: 'prev,next',
    center: 'title',
    right: '',
  },
  height: 'auto',
  events: props.events,
  eventClick,
  dateClick: dateEvent,
  datesSet,
  eventDidMount: (info) => {
    info.el.title = (info.event.extendedProps.tooltip as string | undefined) ?? ''
  },
  dayCellClassNames: (info) => (toDateKey(info.date) === props.selectedDate ? ['calendar-day-selected'] : []),
}))
</script>
