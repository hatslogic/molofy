<script setup lang="ts">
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
 * Single-date Flatpickr matching molofy-ui Flatpickers Basic (`d M, Y` display),
 * while keeping Y-m-d in v-model for API filters.
 */
const model = defineModel<string>({ default: '' });

/** Stable config so vue-flatpickr does not re-init on every render. */
const config = {
    altInput: true,
    altInputClass: 'form-control',
    altFormat: 'd M, Y',
    dateFormat: 'Y-m-d',
    disableMobile: true,
};

/**
 * Format a Date as local Y-m-d (avoid UTC shift from toISOString).
 */
const toYmd = (date: Date): string => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
};

/**
 * Keep the parent model as a Y-m-d string (or empty).
 */
const onUpdate = (
    value: string | Date | number | (string | Date)[] | null,
): void => {
    if (value === null || value === undefined || value === '') {
        model.value = '';

        return;
    }

    if (Array.isArray(value)) {
        const first = value[0];

        if (first === null || first === undefined || first === '') {
            model.value = '';

            return;
        }

        model.value = first instanceof Date ? toYmd(first) : String(first);

        return;
    }

    if (value instanceof Date) {
        model.value = toYmd(value);

        return;
    }

    model.value = String(value);
};
</script>

<template>
    <FlatPickr
        :id="id"
        class="form-control"
        :model-value="model || null"
        :config="config"
        :placeholder="placeholder"
        v-bind="$attrs"
        @update:model-value="onUpdate"
    />
</template>
