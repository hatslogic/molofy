<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import type { WebsiteAvailabilityMap } from '@/types';
import {
    BOOKING_WINDOW,
    addMonths,
    firstAvailableDate,
    getAvailability,
    parseISODate,
    toISODate,
    type AvailabilityStatus,
} from '@/website/utils/availability';

const props = withDefaults(
    defineProps<{
        capacity: number;
        availability?: WebsiteAvailabilityMap;
        modelValue?: string | null;
        compact?: boolean;
    }>(),
    {
        availability: () => ({}),
        modelValue: null,
        compact: true,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | null];
}>();

const { t, locale } = useTranslations();

const weekdays = computed(() => [
    t('Mo'),
    t('Tu'),
    t('We'),
    t('Th'),
    t('Fr'),
    t('Sa'),
    t('Su'),
]);

const today = new Date();
const minMonth = new Date(today.getFullYear(), today.getMonth(), 1);
const maxMonthDate = addMonths(today, BOOKING_WINDOW);
const maxMonth = new Date(
    maxMonthDate.getFullYear(),
    maxMonthDate.getMonth(),
    1,
);

const initial =
    parseISODate(props.modelValue ?? '') ??
    firstAvailableDate(props.availability, props.capacity);

const view = ref(new Date(initial.getFullYear(), initial.getMonth(), 1));

watch(
    () => props.modelValue,
    (iso) => {
        const date = parseISODate(iso ?? '');
        if (!date) {
            return;
        }

        view.value = new Date(date.getFullYear(), date.getMonth(), 1);
    },
);

const monthLabel = computed(() =>
    view.value.toLocaleDateString(locale.value, {
        month: 'long',
        year: 'numeric',
    }),
);

const canPrev = computed(() => view.value > minMonth);
const canNext = computed(() => view.value < maxMonth);

type DayCell = {
    day: number;
    iso: string;
    status: AvailabilityStatus;
    free: number;
    disabled: boolean;
    selected: boolean;
    label: string;
};

const days = computed<DayCell[]>(() => {
    const y = view.value.getFullYear();
    const m = view.value.getMonth();
    const count = new Date(y, m + 1, 0).getDate();
    const cells: DayCell[] = [];

    for (let d = 1; d <= count; d += 1) {
        const date = new Date(y, m, d);
        const iso = toISODate(date);
        const availability = getAvailability(
            iso,
            props.availability,
            props.capacity,
        );
        const selected = iso === props.modelValue;
        const disabled = availability.free === 0;

        let statusText = '';
        if (availability.status === 'past') {
            statusText = t('not bookable');
        } else if (availability.status === 'closed') {
            statusText = t('no departure');
        } else if (availability.status === 'full') {
            statusText = t('fully booked');
        } else {
            statusText = t('{count} free', { count: availability.free });
        }

        cells.push({
            day: d,
            iso,
            status: availability.status,
            free: availability.free,
            disabled,
            selected,
            label: `${date.toLocaleDateString(locale.value, {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            })}, ${statusText}`,
        });
    }

    return cells;
});

const leadingEmpty = computed(() => {
    const offset = (view.value.getDay() + 6) % 7;
    return Array.from({ length: offset }, (_, i) => i);
});

function prevMonth(): void {
    if (!canPrev.value) {
        return;
    }

    view.value = new Date(
        view.value.getFullYear(),
        view.value.getMonth() - 1,
        1,
    );
}

function nextMonth(): void {
    if (!canNext.value) {
        return;
    }

    view.value = new Date(
        view.value.getFullYear(),
        view.value.getMonth() + 1,
        1,
    );
}

function selectDay(day: DayCell): void {
    if (day.disabled) {
        return;
    }

    emit('update:modelValue', day.iso);
}
</script>

<template>
    <div class="cal" :class="{ 'cal--compact': compact }">
        <div class="cal-head">
            <button
                type="button"
                class="cal-nav"
                :aria-label="t('Previous Month')"
                :disabled="!canPrev"
                @click="prevMonth"
            >
                <i class="icon-chevron-left" aria-hidden="true"></i>
            </button>
            <p class="cal-month" aria-live="polite">{{ monthLabel }}</p>
            <button
                type="button"
                class="cal-nav"
                :aria-label="t('Next Month')"
                :disabled="!canNext"
                @click="nextMonth"
            >
                <i class="icon-chevron-right" aria-hidden="true"></i>
            </button>
        </div>

        <div class="cal-grid">
            <span
                v-for="weekday in weekdays"
                :key="weekday"
                class="cal-wd"
                aria-hidden="true"
                >{{ weekday }}</span
            >

            <span
                v-for="empty in leadingEmpty"
                :key="`empty-${empty}`"
                class="cal-empty"
            ></span>

            <button
                v-for="day in days"
                :key="day.iso"
                type="button"
                class="cal-day"
                :class="[`is-${day.status}`, { 'is-selected': day.selected }]"
                :data-date="day.iso"
                :disabled="day.disabled"
                :aria-pressed="day.selected"
                :aria-label="day.label"
                @click="selectDay(day)"
            >
                <span class="cal-num">{{ day.day }}</span>
                <span v-if="!compact && day.free > 0" class="cal-free">{{
                    t('{count} free', { count: day.free })
                }}</span>
            </button>
        </div>

        <ul class="cal-legend">
            <li><span class="dot dot--ok"></span>{{ t('Available') }}</li>
            <li><span class="dot dot--few"></span>{{ t('Few Spots') }}</li>
            <li><span class="dot dot--full"></span>{{ t('Fully Booked') }}</li>
        </ul>
    </div>
</template>

<style lang="scss">
@use '../scss/variables' as *;

$success: #1f7a4d;
$success-bg: #e6f5ec;
$warn: #9a5b08;
$warn-bg: #fdf1dc;
$danger-bg: #fbe7e7;

.cal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
}

.cal-month {
    margin: 0;
    font-weight: 600;
    font-size: 1.05rem;
    color: $ink;
}

.cal-nav {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border: 1px solid $line-strong;
    border-radius: 50%;
    background: $white;
    color: $navy;
    transition:
        background-color 0.2s,
        border-color 0.2s,
        color 0.2s;

    &:hover:not(:disabled) {
        background: $navy;
        border-color: $navy;
        color: $white;
    }

    &:disabled {
        opacity: 0.35;
        cursor: not-allowed;
    }
}

.cal-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 6px;
}

.cal-wd {
    padding-bottom: 8px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    text-align: center;
    color: $muted;
}

.cal-empty {
    min-height: 1px;
}

.cal-day {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    min-height: 58px;
    padding: 6px 2px;
    border: 1.5px solid transparent;
    border-radius: 8px;
    background: transparent;
    color: $ink;
    line-height: 1.1;
    transition:
        background-color 0.2s,
        border-color 0.2s,
        color 0.2s,
        transform 0.2s;
}

.cal-num {
    font-weight: 600;
    font-size: 15px;
}

.cal-free {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.02em;
}

.cal-day.is-past {
    color: $muted;
    cursor: default;
}

.cal-day.is-closed {
    background: #e8eaed;
    color: $muted;
    cursor: not-allowed;

    .cal-num {
        text-decoration: line-through;
    }
}

.cal-day.is-full {
    background: $danger-bg;
    color: $danger;
    cursor: not-allowed;
}

.cal-day.is-available {
    background: $success-bg;
    color: $success;
}

.cal-day.is-few {
    background: $warn-bg;
    color: $warn;
}

.cal-day.is-available:hover,
.cal-day.is-few:hover {
    border-color: currentColor;
    transform: translateY(-1px);
}

.cal-day.is-selected,
.cal-day.is-selected:hover {
    background: $navy;
    border-color: $navy;
    color: $white;
    box-shadow: 0 8px 18px -10px rgba($navy, 0.8);
}

.cal-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 22px;
    margin: 18px 0 0;
    padding: 0;
    list-style: none;
    font-size: 12.5px;
    color: $muted;

    li {
        display: flex;
        align-items: center;
        gap: 8px;
    }
}

.dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.dot--ok {
    background: $success;
}

.dot--few {
    background: $warn;
}

.dot--full {
    background: $danger;
}

.cal--compact {
    .cal-head {
        margin-bottom: 10px;
    }

    .cal-month {
        font-size: 0.92rem;
    }

    .cal-nav {
        width: 30px;
        height: 30px;
    }

    .cal-grid {
        gap: 4px;
    }

    .cal-wd {
        font-size: 12px;
        padding-bottom: 4px;
        letter-spacing: 0.04em;
    }

    .cal-day {
        min-height: 32px;
        border-radius: 6px;
    }

    .cal-num {
        font-size: 12.5px;
    }

    .cal-legend {
        gap: 6px 14px;
        margin-top: 12px;
        font-size: 12px;
    }
}
</style>
