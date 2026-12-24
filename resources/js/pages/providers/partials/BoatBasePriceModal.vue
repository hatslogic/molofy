<script setup lang="ts">
import { BButton, BFormInput, BModal } from 'bootstrap-vue-next';
import { watch } from 'vue';
import ProviderBoatController from '@/actions/App/Modules/Provider/Http/Controllers/ProviderBoatController';
import { useActionForm } from '@/composables/useActionForm';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import { categoryLabel } from '@/pages/providers/categoryLabel';
import type {
    BoatBasePriceFormData,
    ProviderBoatShow,
    ProviderBoatShowExperience,
} from '@/types/provider';

const props = defineProps<{
    boat: ProviderBoatShow;
    experience: ProviderBoatShowExperience | null;
}>();

const open = defineModel<boolean>({ required: true });

const { t } = useTranslations();

const { form, submitAction } = useActionForm<BoatBasePriceFormData>({
    experience_id: 0,
    categories: [],
});

/**
 * Fill the base price form from the selected experience categories.
 */
watch(
    () => [open.value, props.experience] as const,
    ([isOpen, experience]) => {
        if (!isOpen || !experience) {
            return;
        }

        form.clearErrors();
        form.defaults({
            experience_id: experience.id,
            categories: experience.categories.map((category) => ({
                id: category.id,
                base_price: category.base_price,
            })),
        });
        form.reset();
    },
    { immediate: true },
);

/**
 * Save category base prices and close the modal.
 */
const submit = (): void => {
    submitAction({
        method: 'put',
        url: ProviderBoatController.updateBasePrices.url({
            provider: props.boat.provider.id,
            boat: props.boat.id,
        }),
        preserveState: true,
        onSuccess: () => {
            open.value = false;
        },
    });
};
</script>

<template>
    <BModal v-model="open">
        <template #title>
            <div class="fw-semibold">{{ t('Edit Base Price') }}</div>
            <div v-if="experience" class="text-muted fs-base fw-normal">
                {{ boat.name }} · {{ experience.title }}
            </div>
        </template>

        <form id="boat-base-price-form" @submit.prevent="submit">
            <div class="row g-3">
                <div
                    v-for="(category, index) in form.categories"
                    :key="category.id"
                    class="col-md-6"
                >
                    <label
                        class="form-label"
                        :for="`base-price-${category.id}`"
                    >
                        {{
                            experience
                                ? categoryLabel(
                                      experience.categories.find(
                                          (item) => item.id === category.id,
                                      ) ?? experience.categories[index],
                                  )
                                : ''
                        }}
                    </label>
                    <BFormInput
                        :id="`base-price-${category.id}`"
                        v-model="category.base_price"
                        type="number"
                        min="0"
                        step="0.01"
                    />
                    <InputError
                        :message="form.errors[`categories.${index}.base_price`]"
                    />
                </div>
            </div>
        </form>

        <template #footer>
            <BButton variant="light" @click="open = false">
                {{ t('Cancel') }}
            </BButton>
            <BButton
                variant="warning"
                type="submit"
                form="boat-base-price-form"
                :disabled="form.processing"
            >
                {{ t('Save') }}
            </BButton>
        </template>
    </BModal>
</template>
