<script setup lang="ts">
import { BFormSelect } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import type {
    DepartureToolbarEmits,
    DepartureToolbarProps,
    DepartureView,
} from '@/types/departures';

const props = defineProps<DepartureToolbarProps>();
const emit = defineEmits<DepartureToolbarEmits>();

const { t } = useTranslations();

const views = computed<{ value: DepartureView; label: string }[]>(() => [
    { value: 'calendar', label: t('Calendar View') },
    { value: 'list', label: t('List View') },
]);

const experienceOptions = computed(() => [
    { value: null, text: t('All Experiences On This Boat') },
    ...props.experiences.map((experience) => ({
        value: experience.id,
        text: experience.title,
    })),
]);

/**
 * Convert the select value into an experience id, or null for all experiences.
 */
function onExperienceChange(value: unknown): void {
    emit('update:experience', value === null ? null : Number(value));
}
</script>

<template>
    <div class="card rounded-3 mb-3">
        <div class="card-body d-flex flex-wrap align-items-end gap-3">
            <div class="d-flex gap-2">
                <button
                    v-for="item in views"
                    :key="item.value"
                    type="button"
                    class="btn btn-sm departure-view-toggle"
                    :class="{ 'is-active': item.value === view }"
                    :aria-pressed="item.value === view"
                    @click="emit('update:view', item.value)"
                >
                    {{ item.label }}
                </button>
            </div>

            <div class="flex-grow-1 departure-experience-filter">
                <label for="departure-experience" class="form-label fs-xs mb-1">
                    {{ t('Experience') }}
                </label>
                <BFormSelect
                    id="departure-experience"
                    :model-value="selectedExperienceId"
                    :options="experienceOptions"
                    @update:model-value="onExperienceChange"
                />
            </div>
        </div>
    </div>
</template>

<style scoped>
.departure-view-toggle {
    background-color: var(--bs-tertiary-bg);
    color: var(--bs-body-color);
    border: 1px solid transparent;
}

.departure-view-toggle.is-active {
    background-color: var(--departure-gold);
    border-color: var(--departure-gold);
    color: #fff;
}

.departure-experience-filter {
    min-width: 220px;
}
</style>
