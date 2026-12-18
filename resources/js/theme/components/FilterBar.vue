<script setup lang="ts">
import {
    BButton,
    BCard,
    BCardBody,
    BCardHeader,
    BCol,
    BFormInput,
    BRow,
} from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import ChoicesSelect from '@/theme/components/ChoicesSelect.vue';
import FlatpickrInput from '@/theme/components/FlatpickrInput.vue';
import FlatpickrRangeInput from '@/theme/components/FlatpickrRangeInput.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { FilterColProps, FilterField } from '@/types/filter';

const props = defineProps<{ fields: FilterField[] }>();
const model = defineModel<Record<string, string>>({ required: true });
const emit = defineEmits<{ reset: [] }>();

const { t } = useTranslations();

const activeFilterCount = computed(
    () =>
        props.fields.filter((field) => {
            if (field.type === 'date-range') {
                return Boolean(
                    model.value[field.fromKey]?.trim() ||
                        model.value[field.toKey]?.trim(),
                );
            }

            return Boolean(model.value[field.key]?.trim());
        }).length,
);

/**
 * Resolve responsive Bootstrap grid column sizes for a filter field.
 */
const colProps = (field: FilterField): FilterColProps => {
    if (field.cols) {
        return field.cols;
    }

    return field.type === 'search'
        ? { sm: 12, md: 6, lg: 4 }
        : { sm: 6, md: 3, lg: 3 };
};

/**
 * Replace the model so the parent is notified of the change.
 */
const update = (key: string, value: string): void => {
    if (model.value[key] !== value) {
        model.value = { ...model.value, [key]: value };
    }
};

/**
 * Persist a select/multiselect value (scalar or array) as a filter string.
 */
const updateSelect = (
    key: string,
    value: string | number | Array<string | number>,
): void => {
    const next = Array.isArray(value)
        ? value.map(String).filter(Boolean).join(',')
        : String(value ?? '');

    update(key, next);
};

/**
 * Build a complete Flatpickr range value from the from/to filter keys.
 */
const rangeValue = (fromKey: string, toKey: string): string => {
    const from = model.value[fromKey]?.trim() ?? '';
    const to = model.value[toKey]?.trim() ?? '';

    if (from && to) {
        return `${from} to ${to}`;
    }

    return '';
};

/**
 * Split a complete Flatpickr range (`Y-m-d to Y-m-d`) into from/to keys.
 * Incomplete mid-selection values are ignored so the picker can finish.
 */
const updateRange = (fromKey: string, toKey: string, value: string): void => {
    const trimmed = value.trim();

    if (!trimmed) {
        if (model.value[fromKey] === '' && model.value[toKey] === '') {
            return;
        }

        model.value = { ...model.value, [fromKey]: '', [toKey]: '' };

        return;
    }

    const parts = trimmed
        .split(/\s+to\s+/i)
        .map((part) => part.trim())
        .filter(Boolean);

    if (parts.length < 2) {
        return;
    }

    const [nextFrom, nextTo] = parts;

    if (model.value[fromKey] === nextFrom && model.value[toKey] === nextTo) {
        return;
    }

    model.value = { ...model.value, [fromKey]: nextFrom, [toKey]: nextTo };
};

/**
 * Clear all configured filter values.
 */
const resetAll = (): void => {
    const cleared = { ...model.value };

    for (const field of props.fields) {
        if (field.type === 'date-range') {
            cleared[field.fromKey] = '';
            cleared[field.toKey] = '';
        } else {
            cleared[field.key] = '';
        }
    }

    model.value = cleared;
    emit('reset');
};
</script>

<template>
    <BCard no-body class="mb-3">
        <BCardHeader
            class="border-light d-flex align-items-center justify-content-between py-2"
        >
            <div class="d-flex align-items-center gap-2">
                <Icon icon="filter-3-line" class="text-muted fs-lg" />
                <h5 class="card-title mb-0 fs-base">{{ t('Filters') }}</h5>
                <span
                    v-if="activeFilterCount > 0"
                    class="badge bg-primary-subtle text-primary rounded-pill"
                >
                    {{ activeFilterCount }}
                </span>
            </div>

            <BButton
                v-if="activeFilterCount > 0"
                variant="light"
                size="sm"
                class="d-inline-flex align-items-center gap-1"
                @click="resetAll"
            >
                <Icon icon="refresh-line" class="fs-sm" />
                <span>{{ t('Reset') }}</span>
            </BButton>
        </BCardHeader>

        <BCardBody>
            <BRow class="g-3 align-items-start">
                <BCol
                    v-for="field in fields"
                    :key="field.key"
                    :sm="colProps(field).sm"
                    :md="colProps(field).md"
                    :lg="colProps(field).lg"
                >
                    <label
                        v-if="field.label"
                        :for="`filter-${field.key}`"
                        class="form-label fs-sm fw-medium text-muted mb-1"
                    >
                        {{ field.label }}
                    </label>

                    <div
                        v-if="field.type === 'search'"
                        class="app-search"
                    >
                        <BFormInput
                            :id="`filter-${field.key}`"
                            :model-value="model[field.key] ?? ''"
                            :debounce="300"
                            type="text"
                            :placeholder="field.placeholder"
                            :class="{ 'pe-4': Boolean(model[field.key]) }"
                            @update:model-value="
                                (value) =>
                                    update(field.key, String(value ?? ''))
                            "
                        />
                        <Icon
                            icon="search-line"
                            class="app-search-icon text-muted"
                        />
                        <button
                            v-if="model[field.key]"
                            type="button"
                            class="btn btn-link btn-sm p-0 position-absolute top-50 end-0 translate-middle-y me-2 text-muted"
                            :aria-label="t('Clear')"
                            @click="update(field.key, '')"
                        >
                            <Icon icon="close-circle-line" class="fs-base" />
                        </button>
                    </div>

                    <FlatpickrInput
                        v-else-if="field.type === 'date'"
                        :id="`filter-${field.key}`"
                        :model-value="model[field.key] ?? ''"
                        :placeholder="field.placeholder"
                        @update:model-value="
                            (value) => update(field.key, value)
                        "
                    />

                    <FlatpickrRangeInput
                        v-else-if="field.type === 'date-range'"
                        :id="`filter-${field.key}`"
                        :model-value="
                            rangeValue(field.fromKey, field.toKey)
                        "
                        :placeholder="field.placeholder"
                        @update:model-value="
                            (value) =>
                                updateRange(field.fromKey, field.toKey, value)
                        "
                    />

                    <div
                        v-else-if="field.type === 'select'"
                        :class="{ 'app-search': Boolean(field.icon) }"
                    >
                        <ChoicesSelect
                            :id="`filter-${field.key}`"
                            class="form-control"
                            :multiple="field.multiple"
                            :model-value="
                                field.multiple
                                    ? (model[field.key] ?? '')
                                          .split(',')
                                          .filter(Boolean)
                                    : (model[field.key] ?? '')
                            "
                            :choice-options="
                                field.multiple
                                    ? {
                                          removeItemButton: true,
                                          placeholder: true,
                                          placeholderValue: field.placeholder,
                                      }
                                    : undefined
                            "
                            @update:model-value="
                                (value) => updateSelect(field.key, value)
                            "
                        >
                            <option v-if="!field.multiple" value="">
                                {{ field.placeholder }}
                            </option>
                            <option
                                v-for="option in field.options"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </ChoicesSelect>
                        <Icon
                            v-if="field.icon"
                            :icon="field.icon"
                            class="app-search-icon text-muted"
                        />
                    </div>
                </BCol>
            </BRow>
        </BCardBody>
    </BCard>
</template>