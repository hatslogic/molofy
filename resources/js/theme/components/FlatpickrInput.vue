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
 * Flatpickr input matching molofy-ui Flatpickers Basic look (`d M, Y`),
 * while keeping Y-m-d in v-model for API filters (Human-Friendly pattern).
 */
const model = defineModel<string>({ default: '' });

/** Stable config — same display as Basic, API value like Human-Friendly. */
const config = {
    altInput: true,
    altInputClass: 'form-control',
    altFormat: 'd M, Y',
    dateFormat: 'Y-m-d',
    disableMobile: true,
};

/**
 * Keep the parent model as a Y-m-d string (or empty).
 */
const onUpdate = (value: string | Date | number | (string | Date)[] | null): void => {
    if (value === null || value === undefined || value === '') {
        model.value = '';

        return;
    }

    const raw = Array.isArray(value) ? value[0] : value;

    model.value =
        raw === null || raw === undefined || raw === '' ? '' : String(raw);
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
