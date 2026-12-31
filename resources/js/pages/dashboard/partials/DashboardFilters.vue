<script setup lang="ts">
import { BButton } from 'bootstrap-vue-next';
import { useTranslations } from '@/composables/useTranslations';
import ChoicesSelect from '@/theme/components/ChoicesSelect.vue';
import FlatpickrInput from '@/theme/components/FlatpickrInput.vue';
import InputError from '@/theme/components/InputError.vue';
import type {
    DashboardFilters,
    DashboardFiltersEmits,
    DashboardFiltersProps,
} from '@/types/dashboard';

defineProps<DashboardFiltersProps>();
const emit = defineEmits<DashboardFiltersEmits>();
const filters = defineModel<DashboardFilters>({ required: true });

const { t } = useTranslations();
</script>

<template>
    <form
        class="d-flex flex-wrap align-items-start gap-2"
        @submit.prevent="emit('apply')"
    >
        <div class="dashboard-filter">
            <label
                for="dashboard-from"
                class="form-label fs-sm fw-medium text-muted mb-1"
            >
                {{ t('Date From') }}
            </label>
            <FlatpickrInput
                id="dashboard-from"
                v-model="filters.departure_from"
                :placeholder="t('Date From')"
            />
            <InputError :message="errors.departure_from" />
        </div>

        <div class="dashboard-filter">
            <label
                for="dashboard-to"
                class="form-label fs-sm fw-medium text-muted mb-1"
            >
                {{ t('Date To') }}
            </label>
            <FlatpickrInput
                id="dashboard-to"
                v-model="filters.departure_to"
                :placeholder="t('Date To')"
            />
            <InputError :message="errors.departure_to" />
        </div>

        <div class="dashboard-filter">
            <label
                for="dashboard-provider"
                class="form-label fs-sm fw-medium text-muted mb-1"
            >
                {{ t('Operator') }}
            </label>
            <ChoicesSelect
                id="dashboard-provider"
                class="form-control"
                :model-value="filters.provider"
                @update:model-value="
                    (value) => (filters.provider = String(value ?? ''))
                "
            >
                <option value="">{{ t('All Operators') }}</option>
                <option
                    v-for="provider in providers"
                    :key="provider.value"
                    :value="provider.value"
                >
                    {{ provider.label }}
                </option>
            </ChoicesSelect>
            <InputError :message="errors.provider" />
        </div>

        <div>
            <span
                class="form-label fs-sm mb-1 d-none d-sm-block invisible"
                aria-hidden="true"
            >
                &nbsp;
            </span>
            <BButton
                type="submit"
                variant="primary"
                :disabled="loading"
                data-test="apply-dashboard-filter"
            >
                {{ t('Apply Filter') }}
            </BButton>
        </div>
    </form>
</template>

<style scoped>
.dashboard-filter {
    flex: 1 1 10rem;
    min-width: 10rem;
}
</style>
