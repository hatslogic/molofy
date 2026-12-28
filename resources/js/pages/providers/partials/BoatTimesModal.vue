<script setup lang="ts">
import { BButton, BFormInput, BModal } from 'bootstrap-vue-next';
import { watch } from 'vue';
import ProviderBoatController from '@/actions/App/Modules/Provider/Http/Controllers/ProviderBoatController';
import { useActionForm } from '@/composables/useActionForm';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import type {
    BoatTimesFormData,
    ProviderBoatShow,
    ProviderBoatShowExperience,
} from '@/types/provider';

const props = defineProps<{
    boat: ProviderBoatShow;
    experience: ProviderBoatShowExperience | null;
}>();

const open = defineModel<boolean>({ required: true });

const { t } = useTranslations();

const { form, submitAction } = useActionForm<BoatTimesFormData>({
    experience_id: 0,
    online_seat_limit: 0,
    default_departure_time: '',
    default_return_time: '',
});

/**
 * Fill the times form from the selected boat and experience.
 */
watch(
    () => [open.value, props.boat, props.experience] as const,
    ([isOpen, boat, experience]) => {
        if (!isOpen || !experience) {
            return;
        }

        form.clearErrors();
        form.defaults({
            experience_id: experience.id,
            online_seat_limit: boat.online_seat_limit,
            default_departure_time: experience.default_departure_time ?? '',
            default_return_time: experience.default_return_time ?? '',
        });
        form.reset();
    },
    { immediate: true },
);

/**
 * Save departure, return, and online limit, then close the modal.
 */
const submit = (): void => {
    submitAction({
        method: 'put',
        url: ProviderBoatController.updateTimes.url({
            provider: props.boat.provider.id,
            boat: props.boat.id,
        }),
        transform: (data) => ({
            experience_id: data.experience_id,
            online_seat_limit: data.online_seat_limit,
            default_departure_time: data.default_departure_time || null,
            default_return_time: data.default_return_time || null,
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
            <div class="fw-semibold">{{ t('Edit Times') }}</div>
            <div v-if="experience" class="text-muted fs-base fw-normal">
                {{ boat.name }} · {{ experience.title }}
            </div>
        </template>

        <form id="boat-times-form" @submit.prevent="submit">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="boat-departure">{{
                        t('Departure')
                    }}</label>
                    <BFormInput
                        id="boat-departure"
                        v-model="form.default_departure_time"
                        type="time"
                    />
                    <InputError :message="form.errors.default_departure_time" />
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="boat-return">{{
                        t('Return')
                    }}</label>
                    <BFormInput
                        id="boat-return"
                        v-model="form.default_return_time"
                        type="time"
                    />
                    <InputError :message="form.errors.default_return_time" />
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="boat-online-limit">{{
                        t('Online Space Limit')
                    }}</label>
                    <BFormInput
                        id="boat-online-limit"
                        v-model.number="form.online_seat_limit"
                        type="number"
                        min="0"
                        :max="boat.max_capacity"
                    />
                    <InputError :message="form.errors.online_seat_limit" />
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
                form="boat-times-form"
                :disabled="form.processing"
            >
                {{ t('Save') }}
            </BButton>
        </template>
    </BModal>
</template>
