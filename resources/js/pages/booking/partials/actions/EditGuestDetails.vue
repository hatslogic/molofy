<script setup lang="ts">
import { reactive, ref } from 'vue';
import BookingActionController from '@/actions/App/Modules/Booking/Http/Controllers/BookingActionController';
import { useActionForm } from '@/composables/useActionForm';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { BookingView } from '@/types/booking';

interface GuestForm {
    firstName: string;
    lastName: string;
    email: string;
    phoneNumber: string;
}

type GuestErrors = Partial<Record<keyof GuestForm, string>>;

const props = defineProps<{
    booking: BookingView;
}>();

const { t } = useTranslations();

/**
 * Build the editable form from the current guest.
 */
const createInitialForm = (): GuestForm => ({
    firstName: props.booking.guest.firstName,
    lastName: props.booking.guest.lastName,
    email: props.booking.guest.email,
    phoneNumber: props.booking.guest.phone,
});

const formState = reactive<GuestForm>(createInitialForm());
const errors = reactive<GuestErrors>({});

const firstNameInput = ref<HTMLInputElement | null>(null);
const lastNameInput = ref<HTMLInputElement | null>(null);
const emailInput = ref<HTMLInputElement | null>(null);
const phoneInput = ref<HTMLInputElement | null>(null);

const { form, submitAction } = useActionForm({
    first_name: '',
    last_name: '',
    email: '',
    mobile_number: '',
});

/**
 * Clear one field error while the admin edits it.
 */
const clearError = (field: keyof GuestForm): void => {
    delete errors[field];
};

/**
 * Validate the guest form before saving.
 */
const validate = (): boolean => {
    Object.keys(errors).forEach((key) => {
        delete errors[key as keyof GuestForm];
    });

    if (!formState.firstName.trim()) {
        errors.firstName = t('First name is required.');
    }

    if (!formState.lastName.trim()) {
        errors.lastName = t('Last name is required.');
    }

    if (!formState.email.trim()) {
        errors.email = t('Email address is required.');
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formState.email.trim())) {
        errors.email = t('Please enter a valid email address.');
    }

    const phoneDigits = formState.phoneNumber.replace(/\D/g, '');

    if (phoneDigits.length < 6 || phoneDigits.length > 15) {
        errors.phoneNumber = t('Enter a valid phone number.');
    }

    const firstInvalidField = (Object.keys(errors) as (keyof GuestForm)[])[0];

    if (firstInvalidField) {
        const fieldRefs = {
            firstName: firstNameInput,
            lastName: lastNameInput,
            email: emailInput,
            phoneNumber: phoneInput,
        };

        fieldRefs[firstInvalidField].value?.focus();
        return false;
    }

    return true;
};

/**
 * Save the guest contact details.
 */
const handleSubmit = (): void => {
    if (!validate()) {
        return;
    }

    submitAction({
        method: 'put',
        url: BookingActionController.updateContact.url(props.booking.id),
        data: () => ({
            first_name: formState.firstName.trim(),
            last_name: formState.lastName.trim(),
            email: formState.email.trim(),
            mobile_number: formState.phoneNumber.trim(),
        }),
        errorMap: {
            firstName: 'first_name',
            lastName: 'last_name',
            email: 'email',
            phoneNumber: 'mobile_number',
        },
        errors,
    });
};

/**
 * Restore the form from the current guest.
 */
const resetForm = (): void => {
    Object.assign(formState, createInitialForm());

    Object.keys(errors).forEach((key) => {
        delete errors[key as keyof GuestForm];
    });

    form.clearErrors();
};
</script>

<template>
    <form novalidate @submit.prevent="handleSubmit" @reset.prevent="resetForm">
        <div class="mb-3">
            <h3 class="h6 mb-1">{{ t('Edit guest details') }}</h3>

            <p class="text-muted small mb-0">
                {{ t('Booking reference') }}: {{ booking.reference }}
            </p>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="guest-first-name" class="form-label">
                    {{ t('First name') }}
                    <span class="text-danger" aria-hidden="true">*</span>
                </label>

                <input
                    id="guest-first-name"
                    ref="firstNameInput"
                    v-model="formState.firstName"
                    type="text"
                    class="form-control"
                    :class="{ 'is-invalid': errors.firstName }"
                    autocomplete="given-name"
                    maxlength="100"
                    required
                    :aria-invalid="!!errors.firstName"
                    :aria-describedby="
                        errors.firstName ? 'guest-first-name-error' : undefined
                    "
                    @input="clearError('firstName')"
                />

                <p
                    v-if="errors.firstName"
                    id="guest-first-name-error"
                    class="invalid-feedback d-block mb-0"
                >
                    {{ errors.firstName }}
                </p>
            </div>

            <div class="col-12 col-md-6">
                <label for="guest-last-name" class="form-label">
                    {{ t('Last name') }}
                    <span class="text-danger" aria-hidden="true">*</span>
                </label>

                <input
                    id="guest-last-name"
                    ref="lastNameInput"
                    v-model="formState.lastName"
                    type="text"
                    class="form-control"
                    :class="{ 'is-invalid': errors.lastName }"
                    autocomplete="family-name"
                    maxlength="100"
                    required
                    :aria-invalid="!!errors.lastName"
                    :aria-describedby="
                        errors.lastName ? 'guest-last-name-error' : undefined
                    "
                    @input="clearError('lastName')"
                />

                <p
                    v-if="errors.lastName"
                    id="guest-last-name-error"
                    class="invalid-feedback d-block mb-0"
                >
                    {{ errors.lastName }}
                </p>
            </div>

            <div class="col-12 col-md-6">
                <label for="guest-email" class="form-label">
                    {{ t('Email address') }}
                    <span class="text-danger" aria-hidden="true">*</span>
                </label>

                <input
                    id="guest-email"
                    ref="emailInput"
                    v-model="formState.email"
                    type="email"
                    class="form-control"
                    :class="{ 'is-invalid': errors.email }"
                    autocomplete="email"
                    maxlength="254"
                    required
                    :aria-invalid="!!errors.email"
                    :aria-describedby="
                        errors.email ? 'guest-email-error' : undefined
                    "
                    @input="clearError('email')"
                />

                <p
                    v-if="errors.email"
                    id="guest-email-error"
                    class="invalid-feedback d-block mb-0"
                >
                    {{ errors.email }}
                </p>
            </div>

            <div class="col-12 col-md-6">
                <label for="guest-phone-number" class="form-label">
                    {{ t('Phone number') }}
                </label>

                <div class="input-group">
                    <span class="input-group-text" aria-hidden="true">
                        <Icon icon="phone-line" />
                    </span>

                    <input
                        id="guest-phone-number"
                        ref="phoneInput"
                        v-model="formState.phoneNumber"
                        type="tel"
                        class="form-control"
                        :class="{ 'is-invalid': errors.phoneNumber }"
                        autocomplete="tel"
                        inputmode="tel"
                        maxlength="50"
                        :aria-invalid="!!errors.phoneNumber"
                        :aria-describedby="
                            errors.phoneNumber ? 'guest-phone-error' : undefined
                        "
                        @input="clearError('phoneNumber')"
                    />
                </div>

                <p
                    v-if="errors.phoneNumber"
                    id="guest-phone-error"
                    class="invalid-feedback d-block mb-0"
                >
                    {{ errors.phoneNumber }}
                </p>
            </div>
        </div>

        <div
            class="alert alert-info d-flex align-items-center gap-2 mt-4 mb-3"
            role="note"
        >
            <Icon icon="information-line" class="fs-xl" />

            <span class="small">
                {{
                    t(
                        'Updating guest contact details will not affect the booking, reserved seats, deposit or remaining balance.',
                    )
                }}
            </span>
        </div>

        <div
            class="d-flex justify-content-end gap-2 border-top border-dashed pt-3"
        >
            <button type="reset" class="btn btn-default">
                {{ t('Reset') }}
            </button>

            <button
                type="submit"
                class="btn btn-primary"
                :disabled="form.processing"
            >
                {{ t('Save changes') }}
            </button>
        </div>
    </form>
</template>
