<script setup lang="ts">
import { BButton, BFormInput, BFormSelect, BModal } from 'bootstrap-vue-next';
import { computed, watch } from 'vue';
import ProviderBoatController from '@/actions/App/Modules/Provider/Http/Controllers/ProviderBoatController';
import { useActionForm } from '@/composables/useActionForm';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import { categoryLabel } from '@/pages/providers/categoryLabel';
import type {
    BoatSeasonalPriceFormData,
    ProviderBoatSeasonalPrice,
    ProviderBoatShow,
    ProviderBoatShowExperience,
} from '@/types/provider';

const props = defineProps<{
    boat: ProviderBoatShow;
    experience: ProviderBoatShowExperience | null;
    seasonalPrice: ProviderBoatSeasonalPrice | null;
}>();

const open = defineModel<boolean>({ required: true });

const { t } = useTranslations();

const { form, submitAction } = useActionForm<BoatSeasonalPriceFormData>({
    experience_id: 0,
    season_id: null,
    prices: [],
});

const seasonOptions = computed(() =>
    props.boat.seasons.map((season) => ({
        value: season.id,
        text: season.name,
    })),
);

const selectedSeasonValue = computed(() => form.season_id ?? 0);

const isEditing = computed(() => props.seasonalPrice !== null);

/**
 * Apply the selected dropdown value to the season id.
 */
const selectSeason = (value: number): void => {
    const season = props.boat.seasons.find((row) => row.id === value);

    form.season_id = season?.id ?? null;
};

/**
 * Default the form to the matching catalog season or the first season.
 */
const defaultSeasonId = (month: number): number | null => {
    const season =
        props.boat.seasons.find((row) => row.month === month) ??
        props.boat.seasons[0];

    return season?.id ?? null;
};

/**
 * Fill the seasonal price form for create or edit.
 */
watch(
    () => [open.value, props.experience, props.seasonalPrice] as const,
    ([isOpen, experience, seasonalPrice]) => {
        if (!isOpen || !experience) {
            return;
        }

        form.clearErrors();
        form.defaults({
            experience_id: experience.id,
            season_id:
                seasonalPrice?.season_id ??
                defaultSeasonId(seasonalPrice?.month ?? 1),
            prices: experience.categories.map((category) => ({
                category_id: category.id,
                price:
                    seasonalPrice?.prices.find(
                        (row) => row.category_id === category.id,
                    )?.price ?? category.base_price,
            })),
        });
        form.reset();
    },
    { immediate: true },
);

/**
 * Create or update recurring month prices, then close the modal.
 */
const submit = (): void => {
    if (!props.experience) {
        return;
    }

    const url = isEditing.value
        ? ProviderBoatController.updateSeasonalPrices.url({
              provider: props.boat.provider.id,
              boat: props.boat.id,
              month: props.seasonalPrice?.month ?? 1,
          })
        : ProviderBoatController.storeSeasonalPrices.url({
              provider: props.boat.provider.id,
              boat: props.boat.id,
          });

    submitAction({
        method: isEditing.value ? 'put' : 'post',
        url,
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
            <div class="fw-semibold">
                {{
                    isEditing
                        ? t('Edit Seasonal Price')
                        : t('Add Seasonal Price')
                }}
            </div>
            <div class="text-muted fs-base fw-normal">
                {{ boat.name }} · {{ t('Seasonal Prices') }}
            </div>
        </template>

        <form id="boat-seasonal-price-form" @submit.prevent="submit">
            <div class="mb-3">
                <label class="form-label" for="seasonal-month">{{
                    t('Season')
                }}</label>
                <BFormSelect
                    id="seasonal-month"
                    :model-value="selectedSeasonValue"
                    :options="seasonOptions"
                    :disabled="isEditing"
                    @update:model-value="selectSeason(Number($event))"
                />
                <InputError :message="form.errors.season_id" />
            </div>
            <div class="row g-3">
                <div
                    v-for="(row, index) in form.prices"
                    :key="row.category_id"
                    class="col-md-6"
                >
                    <label
                        class="form-label"
                        :for="`seasonal-price-${row.category_id}`"
                    >
                        {{
                            experience
                                ? categoryLabel(
                                      experience.categories.find(
                                          (item) => item.id === row.category_id,
                                      ) ?? experience.categories[index],
                                  )
                                : ''
                        }}
                    </label>
                    <BFormInput
                        :id="`seasonal-price-${row.category_id}`"
                        v-model="row.price"
                        type="number"
                        min="0"
                        step="0.01"
                    />
                    <InputError
                        :message="form.errors[`prices.${index}.price`]"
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
                form="boat-seasonal-price-form"
                :disabled="form.processing"
            >
                {{ t('Save') }}
            </BButton>
        </template>
    </BModal>
</template>
