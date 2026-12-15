<script setup lang="ts">
import { BButton, BFormInput, BModal } from 'bootstrap-vue-next';
import { watch } from 'vue';
import ProviderBoatController from '@/actions/App/Modules/Provider/Http/Controllers/ProviderBoatController';
import { useActionForm } from '@/composables/useActionForm';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import type {
    BoatEditFormData,
    BoatEditModalEmits,
    BoatEditModalProps,
} from '@/types/provider';

const props = defineProps<BoatEditModalProps>();
const emit = defineEmits<BoatEditModalEmits>();

const open = defineModel<boolean>({ required: true });

const { t } = useTranslations();

const { form, submitAction } = useActionForm<BoatEditFormData>({
    online_seat_limit: 0,
    experiences: [],
});

/**
 * Fill the form from the selected boat each time the modal opens.
 */
watch(
    () => [open.value, props.boat] as const,
    ([isOpen, boat]) => {
        if (!isOpen || !boat) {
            return;
        }

        form.clearErrors();
        form.defaults({
            online_seat_limit: boat.online_seat_limit,
            experiences: boat.experiences.map((experience) => ({
                id: experience.id,
                title: experience.title,
                default_departure_time: experience.default_departure_time ?? '',
                default_return_time: experience.default_return_time ?? '',
            })),
        });
        form.reset();
    },
    { immediate: true },
);

/**
 * Save the online limit and experience times, then close the modal and reload the list.
 */
const submit = (): void => {
    if (!props.provider || !props.boat) {
        return;
    }

    submitAction({
        method: 'put',
        url: ProviderBoatController.update.url({
            provider: props.provider.id,
            boat: props.boat.id,
        }),
        transform: (data) => ({
            online_seat_limit: data.online_seat_limit,
            experiences: data.experiences.map((experience) => ({
                id: experience.id,
                default_departure_time:
                    experience.default_departure_time || null,
                default_return_time: experience.default_return_time || null,
            })),
        }),
        only: ['providers'],
        preserveState: true,
        onSuccess: () => {
            open.value = false;
            emit('saved');
        },
    });
};
</script>

<template>
    <BModal v-model="open" size="lg" scrollable>
        <template #title>
            <div class="fw-semibold">{{ t('Edit boat experiences') }}</div>
            <div v-if="provider && boat" class="text-muted fs-base fw-normal">
                {{ provider.company_name }} · {{ boat.name }}
            </div>
        </template>

        <form v-if="boat" id="boat-edit-form" @submit.prevent="submit">
            <h5 class="mb-1">{{ boat.name }}</h5>
            <p class="text-muted mb-3">
                {{
                    t(
                        ':type · Capacity :count. Set departure and return times as well as the online space limit for each experience.',
                        { type: boat.boat_type, count: boat.max_capacity },
                    )
                }}
            </p>

            <fieldset
                v-for="(experience, index) in form.experiences"
                :key="experience.id"
                class="border rounded-3 bg-light p-3 mb-3"
            >
                <legend class="float-none w-auto fs-base fw-semibold px-2 mb-0">
                    {{ experience.title }}
                </legend>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label
                            class="form-label text-muted"
                            :for="`departure_${experience.id}`"
                            >{{ t('Departure') }}</label
                        >
                        <BFormInput
                            :id="`departure_${experience.id}`"
                            v-model="experience.default_departure_time"
                            type="time"
                        />
                        <InputError
                            :message="
                                form.errors[
                                    `experiences.${index}.default_departure_time`
                                ]
                            "
                        />
                    </div>
                    <div class="col-md-4">
                        <label
                            class="form-label text-muted"
                            :for="`return_${experience.id}`"
                            >{{ t('Return') }}</label
                        >
                        <BFormInput
                            :id="`return_${experience.id}`"
                            v-model="experience.default_return_time"
                            type="time"
                        />
                        <InputError
                            :message="
                                form.errors[
                                    `experiences.${index}.default_return_time`
                                ]
                            "
                        />
                    </div>
                    <div class="col-md-4">
                        <label
                            class="form-label text-muted"
                            :for="`online_${experience.id}`"
                            >{{ t('Online space limit') }}</label
                        >
                        <BFormInput
                            :id="`online_${experience.id}`"
                            v-model.number="form.online_seat_limit"
                            type="number"
                            min="0"
                            :max="boat.max_capacity"
                        />
                        <InputError :message="form.errors.online_seat_limit" />
                    </div>
                </div>
            </fieldset>
        </form>

        <template #footer>
            <BButton variant="light" @click="open = false">
                {{ t('Cancel') }}
            </BButton>
            <BButton
                variant="primary"
                type="submit"
                form="boat-edit-form"
                :disabled="form.processing"
            >
                {{ t('Save experience settings') }}
            </BButton>
        </template>
    </BModal>
</template>
