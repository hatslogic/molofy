<script setup lang="ts">
import { BFormSelect } from 'bootstrap-vue-next';
import { useId } from 'vue';
import { useTranslations } from '@/composables/useTranslations';

withDefaults(
    defineProps<{
        options?: number[];
    }>(),
    {
        options: () => [5, 10, 15, 20],
    },
);

const model = defineModel<number>({ required: true });

const selectId = useId();
const { t } = useTranslations();
</script>

<template>
    <div class="d-inline-flex align-items-center gap-2">
        <label :for="selectId" class="text-muted fs-sm text-nowrap mb-0">
            {{ t('Rows per page') }}
        </label>
        <BFormSelect
            :id="selectId"
            v-model="model"
            class="form-select form-control w-auto"
            :aria-label="t('Rows per page')"
        >
            <option v-for="size in options" :key="size" :value="size">
                {{ size }}
            </option>
        </BFormSelect>
    </div>
</template>
