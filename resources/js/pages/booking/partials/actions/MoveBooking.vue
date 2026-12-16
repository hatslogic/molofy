<script setup lang="ts">
import { computed, reactive } from 'vue';
import BookingActionController from '@/actions/App/Modules/Booking/Http/Controllers/BookingActionController';
import { useActionForm } from '@/composables/useActionForm';
import { useBookingFormat } from '@/composables/bookings/useBookingFormat';
import { useTranslations } from '@/composables/useTranslations';
import type { BookingMoveOption, BookingView } from '@/types/booking';

const props = defineProps<{
    booking: BookingView;
}>();

const { t } = useTranslations();
const { formatMoney, formatDate } = useBookingFormat();

const departureOptions = computed(() => props.booking.move_options);

const reasons = computed(() => [
    { value: 'guest_request', label: t('Guest request') },
    { value: 'weather', label: t('Weather conditions') },
    { value: 'operator_request', label: t('Operator request') },
    { value: 'operational', label: t('Operational reasons') },
    { value: 'other', label: t('Other') },
]);

const initialDate = props.booking.move_options[0]?.departure_date ?? '';
const initialDeparture = props.booking.move_options[0]?.id ?? '';

const form = reactive({
    departureDate: initialDate,
    departureId: initialDeparture as number | '',
    reason: '',
    notes: '',
    sendConfirmation: true,
});

const errors = reactive({
    departureDate: '',
    departureId: '',
    reason: '',
});

const { form: submit, submitAction } = useActionForm({
    departure_id: '' as number | '',
    reason: '',
    note: '',
    notify_guest: true,
});

const totalSeats = computed(
    () => props.booking.passengers.adults + props.booking.passengers.children,
);

const dateOptions = computed(() => [
    ...new Set(
        departureOptions.value.map((departure) => departure.departure_date),
    ),
]);

const availableDepartures = computed(() =>
    departureOptions.value.filter(
        (departure) => departure.departure_date === form.departureDate,
    ),
);

const selectedDeparture = computed(() =>
    availableDepartures.value.find(
        (departure) => departure.id === form.departureId,
    ),
);

const remainingSeats = computed(() =>
    selectedDeparture.value
        ? selectedDeparture.value.free_seats - totalSeats.value
        : 0,
);

/**
 * Format an amount in the booking currency.
 */
const formatCurrency = (amount: number): string =>
    formatMoney(amount, props.booking.currency);

/**
 * Update the departure when the date changes.
 */
const handleDateChange = (): void => {
    form.departureId = availableDepartures.value[0]?.id ?? '';
    errors.departureId = '';
};

/**
 * Clear one field error while the admin edits it.
 */
const clearError = (field: keyof typeof errors): void => {
    errors[field] = '';
};

/**
 * Validate the move form before submitting.
 */
const validate = (): boolean => {
    errors.departureDate = '';
    errors.departureId = '';
    errors.reason = '';

    if (!form.departureDate) {
        errors.departureDate = t('Please select a departure date.');
    }

    if (!selectedDeparture.value) {
        errors.departureId = t('Please select an available departure.');
    } else if (remainingSeats.value < 0) {
        errors.departureId = t('There are not enough seats available.');
    }

    if (!form.reason) {
        errors.reason = t('Please select a reason for moving.');
    }

    return !Object.values(errors).some(Boolean);
};

/**
 * Submit the move to another departure of the same experience.
 */
const handleSubmit = (): void => {
    if (!validate()) {
        return;
    }

    const selected = reasons.value.find(
        (reason) => reason.value === form.reason,
    );

    submitAction({
        method: 'post',
        url: BookingActionController.move.url(props.booking.id),
        data: () => ({
            departure_id: form.departureId,
            reason: selected?.label ?? form.reason,
            note: form.notes,
            notify_guest: form.sendConfirmation,
        }),
        errorMap: {
            departureId: 'departure_id',
            reason: 'reason',
        },
        errors,
    });
};

/**
 * Restore the move form to the first available departure.
 */
const resetForm = (): void => {
    form.departureDate = initialDate;
    form.departureId = initialDeparture;
    form.reason = '';
    form.notes = '';
    form.sendConfirmation = true;
    clearError('departureDate');
    clearError('departureId');
    clearError('reason');
    submit.clearErrors();
};

/**
 * Label a departure with its free seats.
 */
const seatLabel = (departure: BookingMoveOption): string =>
    t(':count places available', { count: departure.free_seats });
</script>

<template>
    <form novalidate @submit.prevent="handleSubmit" @reset.prevent="resetForm">
        <div class="mb-4">
            <h3 class="h6 mb-1">{{ t('Move booking') }}</h3>

            <p class="text-muted small mb-0">
                {{ t('Move this booking to another same-price departure') }} ·
                {{ booking.reference }}
            </p>
        </div>

        <section class="mb-4" aria-labelledby="current-booking-heading">
            <h4 id="current-booking-heading" class="h6 mb-3">
                {{ t('Current booking') }}
            </h4>

            <dl class="mb-0">
                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Lead guest') }}
                    </dt>
                    <dd class="mb-0 text-end fw-medium">
                        {{ booking.guest.firstName }}
                        {{ booking.guest.lastName }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Experience') }}
                    </dt>
                    <dd class="mb-0 text-end fw-medium">
                        {{ booking.experience.name }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Departure date') }}
                    </dt>
                    <dd class="mb-0 text-end">
                        {{ formatDate(booking.experience.departureDate) }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Departure time') }}
                    </dt>
                    <dd class="mb-0 text-end">
                        {{ booking.experience.departureTime }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Passengers') }}
                    </dt>
                    <dd class="mb-0 text-end">
                        {{ booking.passengers.adults }} {{ t('adults') }},
                        {{ booking.passengers.children }} {{ t('children') }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Total seats required') }}
                    </dt>
                    <dd class="mb-0 text-end">{{ totalSeats }}</dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Ticket prices') }}
                    </dt>
                    <dd class="mb-0 text-end">
                        {{ formatCurrency(booking.experience.adultPrice) }}
                        {{ t('adult') }} ·
                        {{ formatCurrency(booking.experience.childPrice) }}
                        {{ t('child') }}
                    </dd>
                </div>
            </dl>
        </section>

        <div class="mb-3">
            <label for="move-date" class="form-label">
                {{ t('New departure date') }}
                <span class="text-danger" aria-hidden="true">*</span>
            </label>

            <select
                id="move-date"
                v-model="form.departureDate"
                class="form-select"
                :aria-invalid="!!errors.departureDate"
                @change="handleDateChange"
            >
                <option v-if="dateOptions.length === 0" value="">
                    {{
                        t(
                            'There are no other open departures with enough free seats.',
                        )
                    }}
                </option>
                <option v-for="date in dateOptions" :key="date" :value="date">
                    {{ formatDate(date) }}
                </option>
            </select>

            <p
                v-if="errors.departureDate"
                class="text-danger small"
                role="alert"
            >
                {{ errors.departureDate }}
            </p>
        </div>

        <fieldset class="mb-3">
            <legend class="form-label">{{ t('Available departures') }}</legend>

            <p v-if="availableDepartures.length === 0" class="text-muted small">
                {{ t('No departures are available for this date.') }}
            </p>

            <label
                v-for="departure in availableDepartures"
                :key="departure.id"
                class="border rounded p-3 mb-2 d-flex align-items-center gap-3"
                :class="{
                    'border-primary bg-light':
                        form.departureId === departure.id,
                }"
            >
                <input
                    v-model="form.departureId"
                    type="radio"
                    name="departure"
                    :value="departure.id"
                    :disabled="departure.free_seats < totalSeats"
                    @change="clearError('departureId')"
                />

                <span class="flex-grow-1">
                    <strong class="d-block">
                        {{ departure.departure_time }} –
                        {{ departure.return_time }}
                    </strong>

                    <span class="text-muted small">
                        {{ departure.free_seats - totalSeats }}
                        {{ t('seats remaining after moving') }}
                    </span>
                </span>

                <span class="badge text-bg-success">
                    {{ seatLabel(departure) }}
                </span>
            </label>

            <p v-if="errors.departureId" class="text-danger small" role="alert">
                {{ errors.departureId }}
            </p>
        </fieldset>

        <div class="mb-3">
            <label for="move-reason" class="form-label">
                {{ t('Reason for moving') }}
                <span class="text-danger" aria-hidden="true">*</span>
            </label>

            <select
                id="move-reason"
                v-model="form.reason"
                class="form-select"
                :aria-invalid="!!errors.reason"
                @change="clearError('reason')"
            >
                <option value="">{{ t('Select a reason') }}</option>

                <option
                    v-for="reason in reasons"
                    :key="reason.value"
                    :value="reason.value"
                >
                    {{ reason.label }}
                </option>
            </select>

            <p v-if="errors.reason" class="text-danger small" role="alert">
                {{ errors.reason }}
            </p>
        </div>

        <div class="mb-4">
            <label for="move-notes" class="form-label">
                {{ t('Internal notes (optional)') }}
            </label>

            <textarea
                id="move-notes"
                v-model="form.notes"
                class="form-control"
                rows="3"
                maxlength="1000"
                :placeholder="t('Enter additional information...')"
            ></textarea>
        </div>

        <section class="mb-4" aria-labelledby="move-payment-heading">
            <h4 id="move-payment-heading" class="h6 mb-3">
                {{ t('Payment summary') }}
            </h4>

            <dl class="mb-0">
                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Original booking total') }}
                    </dt>
                    <dd class="mb-0">
                        {{ formatCurrency(booking.payment.total) }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Deposit already paid') }}
                    </dt>
                    <dd class="mb-0 text-success">
                        {{ formatCurrency(booking.payment.deposit) }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        {{ t('Remaining balance') }}
                    </dt>
                    <dd class="mb-0">
                        {{ formatCurrency(booking.payment.balance) }}
                    </dd>
                </div>
            </dl>
        </section>

        <div
            class="alert alert-success alert-bordered border-start border-success small"
            role="note"
        >
            <i class="ri-check-line me-2" aria-hidden="true"></i>
            {{
                t(
                    'Existing deposit and booking price will be retained. Moving is only allowed to experiences with the same ticket prices and when enough seats are available.',
                )
            }}
        </div>

        <div class="form-check mb-4">
            <input
                id="send-move-confirmation"
                v-model="form.sendConfirmation"
                class="form-check-input"
                type="checkbox"
            />

            <label for="send-move-confirmation" class="form-check-label">
                {{
                    t(
                        'Send updated booking confirmation and e-ticket to the guest',
                    )
                }}
            </label>
        </div>

        <div class="border rounded p-3 mb-3">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-5">
                    <span class="text-muted small d-block">{{
                        t('Current')
                    }}</span>

                    <strong>{{ booking.experience.name }}</strong>

                    <span class="d-block small">
                        {{ formatDate(booking.experience.departureDate) }},
                        {{ booking.experience.departureTime }}
                    </span>
                </div>

                <div class="col-12 col-md-2 text-center">
                    <i class="ri-arrow-right-line" aria-hidden="true"></i>
                    <span class="visually-hidden">{{ t('Moves to') }}</span>
                </div>

                <div class="col-12 col-md-5">
                    <span class="text-muted small d-block">{{ t('New') }}</span>

                    <strong>{{ booking.experience.name }}</strong>

                    <span class="d-block small">
                        {{
                            selectedDeparture
                                ? formatDate(selectedDeparture.departure_date)
                                : t('Select departure')
                        }},
                        {{ selectedDeparture?.departure_time ?? '—' }}
                    </span>
                </div>
            </div>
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
                :disabled="submit.processing"
            >
                {{ t('Confirm & move booking') }}
            </button>
        </div>
    </form>
</template>
