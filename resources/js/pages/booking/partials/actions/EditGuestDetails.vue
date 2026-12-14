<script setup lang="ts">
import { reactive, ref } from 'vue';
import Icon from '@/theme/components/wrappers/Icon.vue';

interface Guest {
    firstName: string;
    lastName: string;
    email: string;
    phone: string;
}

interface Booking {
    reference: string;
    guest: Guest;
}

interface GuestForm {
    firstName: string;
    lastName: string;
    email: string;
    countryCode: string;
    phoneNumber: string;
}

type GuestErrors = Partial<Record<keyof GuestForm, string>>;

const props = defineProps<{
    booking: Booking;
}>();

// Extract the country code from the existing phone number.
function getInitialPhone(phone: string) {
    const match = phone.match(/^(\+\d{1,3})\s*(.*)$/);

    return {
        countryCode: match?.[1] ?? '+49',
        phoneNumber: match?.[2] ?? phone,
    };
}

function createInitialForm(): GuestForm {
    const phone = getInitialPhone(props.booking.guest.phone);

    return {
        firstName: props.booking.guest.firstName,
        lastName: props.booking.guest.lastName,
        email: props.booking.guest.email,
        countryCode: phone.countryCode,
        phoneNumber: phone.phoneNumber,
    };
}

// Independent editable form state.
const form = reactive<GuestForm>(createInitialForm());

const errors = reactive<GuestErrors>({});

const formMessage = ref('');

// References for focusing the first invalid field.
const firstNameInput = ref<HTMLInputElement | null>(null);
const lastNameInput = ref<HTMLInputElement | null>(null);
const emailInput = ref<HTMLInputElement | null>(null);
const phoneInput = ref<HTMLInputElement | null>(null);

function clearError(field: keyof GuestForm) {
    delete errors[field];
    formMessage.value = '';
}

function validate(): boolean {
    Object.keys(errors).forEach((key) => {
        delete errors[key as keyof GuestForm];
    });

    formMessage.value = '';

    if (!form.firstName.trim()) {
        errors.firstName = 'First name is required.';
    } else if (form.firstName.trim().length > 100) {
        errors.firstName = 'First name cannot exceed 100 characters.';
    }

    if (!form.lastName.trim()) {
        errors.lastName = 'Last name is required.';
    } else if (form.lastName.trim().length > 100) {
        errors.lastName = 'Last name cannot exceed 100 characters.';
    }

    if (!form.email.trim()) {
        errors.email = 'Email address is required.';
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
        errors.email = 'Please enter a valid email address.';
    } else if (form.email.length > 254) {
        errors.email = 'Email address is too long.';
    }

    const phoneDigits = form.phoneNumber.replace(/\D/g, '');

    if (phoneDigits.length < 6 || phoneDigits.length > 15) {
        errors.phoneNumber = 'Enter a valid phone number.';
    }

    const firstInvalidField = (Object.keys(errors) as (keyof GuestForm)[])[0];

    if (firstInvalidField) {
        const fieldRefs = {
            firstName: firstNameInput,
            lastName: lastNameInput,
            email: emailInput,
            countryCode: phoneInput,
            phoneNumber: phoneInput,
        };

        fieldRefs[firstInvalidField].value?.focus();
        return false;
    }

    return true;
}

function handleSubmit() {
    if (!validate()) {
        return;
    }

    formMessage.value =
        'Validation passed. The save request will be connected when the Laravel endpoint is ready.';
}

function resetForm() {
    Object.assign(form, createInitialForm());

    Object.keys(errors).forEach((key) => {
        delete errors[key as keyof GuestForm];
    });

    formMessage.value = '';
}
</script>

<template>
    <form novalidate @submit.prevent="handleSubmit" @reset.prevent="resetForm">
        <div class="mb-3">
            <h3 class="h6 mb-1">Edit guest details</h3>

            <p class="text-muted small mb-0">
                Booking reference: {{ booking.reference }}
            </p>
        </div>

        <div class="row g-3">
            <!-- First name -->
            <div class="col-12 col-md-6">
                <label for="guest-first-name" class="form-label">
                    First name
                    <span class="text-danger" aria-hidden="true">*</span>
                </label>

                <input
                    id="guest-first-name"
                    ref="firstNameInput"
                    v-model="form.firstName"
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

            <!-- Last name -->
            <div class="col-12 col-md-6">
                <label for="guest-last-name" class="form-label">
                    Last name
                    <span class="text-danger" aria-hidden="true">*</span>
                </label>

                <input
                    id="guest-last-name"
                    ref="lastNameInput"
                    v-model="form.lastName"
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

            <!-- Email -->
            <div class="col-12 col-md-6">
                <label for="guest-email" class="form-label">
                    Email address
                    <span class="text-danger" aria-hidden="true">*</span>
                </label>

                <input
                    id="guest-email"
                    ref="emailInput"
                    v-model="form.email"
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

            <!-- Phone -->
            <div class="col-12 col-md-6">
                <label for="guest-phone-number" class="form-label">
                    Phone number
                </label>

                <div class="input-group">
                    <span class="input-group-text" aria-hidden="true">
                        <Icon icon="phone" set="lucide" />
                    </span>

                    <select
                        id="guest-country-code"
                        v-model="form.countryCode"
                        class="form-select"
                        style="max-width: 8rem"
                        aria-label="Phone country calling code"
                    >
                        <option value="+49">DE +49</option>
                        <option value="+33">FR +33</option>
                        <option value="+44">GB +44</option>
                        <option value="+1">US +1</option>
                        <option value="+91">IN +91</option>
                    </select>

                    <input
                        id="guest-phone-number"
                        ref="phoneInput"
                        v-model="form.phoneNumber"
                        type="tel"
                        class="form-control"
                        :class="{ 'is-invalid': errors.phoneNumber }"
                        autocomplete="tel-national"
                        inputmode="tel"
                        maxlength="20"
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

        <!-- Information message -->
        <div
            class="alert alert-info d-flex align-items-center gap-2 mt-4 mb-3"
            role="note"
        >
            <Icon icon="info" set="lucide" class="fs-xl" />

            <span class="small">
                Updating guest contact details will not affect the booking,
                reserved seats, deposit or remaining balance.
            </span>
        </div>

        <!-- Form feedback -->
        <div
            v-if="formMessage"
            class="alert alert-success alert-bordered border-start border-success"
            role="status"
            aria-live="polite"
        >
            {{ formMessage }}
        </div>

        <!-- Actions -->
        <div
            class="d-flex justify-content-end gap-2 border-top border-dashed pt-3"
        >
            <button type="reset" class="btn btn-default">Reset</button>

            <button type="submit" class="btn btn-primary">Save changes</button>
        </div>
    </form>
</template>
