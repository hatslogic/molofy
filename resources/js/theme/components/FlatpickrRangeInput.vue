<script setup lang="ts">
import flatpickr from 'flatpickr';
import { computed } from 'vue';
import FlatPickr from 'vue-flatpickr-component';

defineOptions({ inheritAttrs: false });

withDefaults(
    defineProps<{
        id?: string;
        placeholder?: string;
    }>(),
    {
        placeholder: '',
    },
);

/**
 * Range Flatpickr matching molofy-ui Flatpickers Range:
 * `{ dateFormat: 'd M, Y', mode: 'range' }`.
 * Parent v-model stays API-friendly: `Y-m-d to Y-m-d` (or empty).
 */
const model = defineModel<string>({ default: '' });

const DISPLAY_FORMAT = 'd M, Y';
const API_FORMAT = 'Y-m-d';
const RANGE_SEP = ' to ';

/** Stable config — same as molofy-ui Range (no altInput). */
const config = {
    mode: 'range' as const,
    dateFormat: DISPLAY_FORMAT,
    disableMobile: true,
};

/**
 * Convert stored `Y-m-d to Y-m-d` into Flatpickr display value.
 */
const displayValue = computed((): string | null => {
    const raw = model.value.trim();

    if (!raw) {
        return null;
    }

    const parts = raw.split(RANGE_SEP).map((part) => part.trim());
    const formatted = parts
        .map((part) => {
            const parsed = flatpickr.parseDate(part, API_FORMAT);

            return parsed
                ? flatpickr.formatDate(parsed, DISPLAY_FORMAT)
                : null;
        })
        .filter((part): part is string => Boolean(part));

    if (formatted.length === 0) {
        return null;
    }

    return formatted.join(RANGE_SEP);
});

/**
 * Emit `Y-m-d to Y-m-d` (complete range) or empty; ignore incomplete mid-selection.
 */
const onUpdate = (
    value: string | Date | number | (string | Date)[] | null,
): void => {
    if (value === null || value === undefined || value === '') {
        model.value = '';

        return;
    }

    let displayParts: string[] = [];

    if (Array.isArray(value)) {
        displayParts = value
            .filter((part) => part !== null && part !== undefined && part !== '')
            .map((part) =>
                part instanceof Date
                    ? flatpickr.formatDate(part, DISPLAY_FORMAT)
                    : String(part),
            );
    } else if (value instanceof Date) {
        displayParts = [flatpickr.formatDate(value, DISPLAY_FORMAT)];
    } else {
        displayParts = String(value)
            .split(RANGE_SEP)
            .map((part) => part.trim())
            .filter(Boolean);
    }

    // Wait until both ends are chosen (same-day range still has two picks / one day twice).
    if (displayParts.length < 2) {
        return;
    }

    const apiParts = displayParts.map((part) => {
        const parsed = flatpickr.parseDate(part, DISPLAY_FORMAT);

        return parsed ? flatpickr.formatDate(parsed, API_FORMAT) : '';
    });

    if (apiParts.some((part) => part === '')) {
        return;
    }

    model.value = apiParts.join(RANGE_SEP);
};
</script>

<template>
    <FlatPickr
        :id="id"
        class="form-control"
        :model-value="displayValue"
        :config="config"
        :placeholder="placeholder"
        v-bind="$attrs"
        @update:model-value="onUpdate"
    />
</template>
