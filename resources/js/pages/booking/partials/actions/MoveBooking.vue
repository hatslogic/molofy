<script setup lang="ts">
import { computed, reactive, ref } from 'vue';

interface Booking {
    reference: string;

    guest: {
        firstName: string;
        lastName: string;
    };

    experience: {
        name: string;
        operator: string;
        departureDate: string;
        departureTime: string;
        endTime: string;
        adultPrice: number;
        childPrice: number;
    };

    payment: {
        total: number;
        deposit: number;
        balance: number;
    };

    passengers: {
        adults: number;
        children: number;
    };
}

const props = defineProps<{
    booking: Booking;
}>();

// Temporary experience options.
// Later these will come from Laravel through Inertia.
const experienceOptions = computed(() => [
    {
        id: 'experience-1',
        name: props.booking.experience.name,
        adultPrice: props.booking.experience.adultPrice,
        childPrice: props.booking.experience.childPrice,
    },
]);

// Temporary departure availability.
const departureOptions = [
    {
        id: 'departure-13-0900',
        date: '2026-12-13',
        startTime: '09:00',
        endTime: '16:30',
        availableSeats: 12,
    },
    {
        id: 'departure-13-1400',
        date: '2026-12-13',
        startTime: '14:00',
        endTime: '21:30',
        availableSeats: 2,
    },
    {
        id: 'departure-14-0900',
        date: '2026-12-14',
        startTime: '09:00',
        endTime: '16:30',
        availableSeats: 15,
    },
];

const reasons = [
    { value: 'guest_request', label: 'Guest request' },
    { value: 'weather', label: 'Weather conditions' },
    { value: 'operator_request', label: 'Operator request' },
    { value: 'operational', label: 'Operational reasons' },
    { value: 'other', label: 'Other' },
];

const form = reactive({
    experienceId: 'experience-1',
    departureDate: '2026-12-13',
    departureId: 'departure-13-0900',
    reason: '',
    notes: '',
    sendConfirmation: true,
});

const errors = reactive({
    experienceId: '',
    departureDate: '',
    departureId: '',
    reason: '',
});

const formMessage = ref('');

// Passenger and seat calculations.
const totalSeats = computed(
    () => props.booking.passengers.adults + props.booking.passengers.children,
);

// Find the selected experience.
const selectedExperience = computed(() =>
    experienceOptions.value.find(
        (experience) => experience.id === form.experienceId,
    ),
);

// Only show departures belonging to the selected date.
const availableDepartures = computed(() =>
    departureOptions.filter(
        (departure) => departure.date === form.departureDate,
    ),
);

// Find the selected departure.
const selectedDeparture = computed(() =>
    availableDepartures.value.find(
        (departure) => departure.id === form.departureId,
    ),
);

// Seats remaining after moving this booking.
const remainingSeats = computed(() =>
    selectedDeparture.value
        ? selectedDeparture.value.availableSeats - totalSeats.value
        : 0,
);

// Calculate the new booking total.
const newBookingTotal = computed(() => {
    if (!selectedExperience.value) return 0;

    return (
        props.booking.passengers.adults * selectedExperience.value.adultPrice +
        props.booking.passengers.children * selectedExperience.value.childPrice
    );
});

// Payment preview.
const additionalPayment = computed(() =>
    Math.max(0, newBookingTotal.value - props.booking.payment.total),
);

const currency = new Intl.NumberFormat('en-IE', {
    style: 'currency',
    currency: 'EUR',
});

function formatCurrency(amount: number) {
    return currency.format(amount);
}

function formatDate(date: string) {
    return new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${date}T12:00:00`));
}

// Update the departure when the date changes.
function handleDateChange() {
    form.departureId = availableDepartures.value[0]?.id ?? '';
    errors.departureId = '';
    formMessage.value = '';
}

function clearError(field: keyof typeof errors) {
    errors[field] = '';
    formMessage.value = '';
}

function validate(): boolean {
    Object.keys(errors).forEach((key) => {
        errors[key as keyof typeof errors] = '';
    });

    formMessage.value = '';

    if (!selectedExperience.value) {
        errors.experienceId = 'Please select an experience.';
    }

    if (!form.departureDate) {
        errors.departureDate = 'Please select a departure date.';
    }

    if (!selectedDeparture.value) {
        errors.departureId = 'Please select an available departure.';
    } else if (remainingSeats.value < 0) {
        errors.departureId = 'There are not enough seats available.';
    }

    if (!form.reason) {
        errors.reason = 'Please select a reason for moving.';
    }

    return !Object.values(errors).some(Boolean);
}

function handleSubmit() {
    if (!validate()) return;

    formMessage.value =
        'Validation passed. The booking move will be submitted when the Laravel endpoint is connected.';
}

function resetForm() {
    form.experienceId = 'experience-1';
    form.departureDate = '2026-12-13';
    form.departureId = 'departure-13-0900';
    form.reason = '';
    form.notes = '';
    form.sendConfirmation = true;

    Object.keys(errors).forEach((key) => {
        errors[key as keyof typeof errors] = '';
    });

    formMessage.value = '';
}
</script>

<template>
    <form novalidate @submit.prevent="handleSubmit" @reset.prevent="resetForm">
        <div class="mb-4">
            <h3 class="h6 mb-1">Move booking</h3>

            <p class="text-muted small mb-0">
                Move this booking to another same-price departure ·
                {{ booking.reference }}
            </p>
        </div>

        <!-- Current booking -->
        <section class="mb-4" aria-labelledby="current-booking-heading">
            <h4 id="current-booking-heading" class="h6 mb-3">
                Current booking
            </h4>

            <dl class="mb-0">
                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">Lead guest</dt>
                    <dd class="mb-0 text-end fw-medium">
                        {{ booking.guest.firstName }}
                        {{ booking.guest.lastName }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">Experience</dt>
                    <dd class="mb-0 text-end fw-medium">
                        {{ booking.experience.name }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">Departure date</dt>
                    <dd class="mb-0 text-end">
                        {{ formatDate(booking.experience.departureDate) }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">Departure time</dt>
                    <dd class="mb-0 text-end">
                        {{ booking.experience.departureTime }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">Passengers</dt>
                    <dd class="mb-0 text-end">
                        {{ booking.passengers.adults }} adults,
                        {{ booking.passengers.children }} children
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        Total seats required
                    </dt>
                    <dd class="mb-0 text-end">{{ totalSeats }}</dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">Ticket prices</dt>
                    <dd class="mb-0 text-end">
                        {{ formatCurrency(booking.experience.adultPrice) }}
                        adult ·
                        {{ formatCurrency(booking.experience.childPrice) }}
                        child
                    </dd>
                </div>
            </dl>
        </section>

        <!-- New experience -->
        <div class="mb-3">
            <label for="move-experience" class="form-label">
                New experience
                <span class="text-danger" aria-hidden="true">*</span>
            </label>

            <select
                id="move-experience"
                v-model="form.experienceId"
                class="form-select"
                :aria-invalid="!!errors.experienceId"
                @change="clearError('experienceId')"
            >
                <option
                    v-for="experience in experienceOptions"
                    :key="experience.id"
                    :value="experience.id"
                >
                    {{ experience.name }} · adult
                    {{ formatCurrency(experience.adultPrice) }} / child
                    {{ formatCurrency(experience.childPrice) }}
                </option>
            </select>

            <p class="form-text">
                Only experiences with the same adult and child ticket prices are
                listed.
            </p>

            <p
                v-if="errors.experienceId"
                class="text-danger small"
                role="alert"
            >
                {{ errors.experienceId }}
            </p>
        </div>

        <!-- New departure date -->
        <div class="mb-3">
            <label for="move-date" class="form-label">
                New departure date
                <span class="text-danger" aria-hidden="true">*</span>
            </label>

            <select
                id="move-date"
                v-model="form.departureDate"
                class="form-select"
                :aria-invalid="!!errors.departureDate"
                @change="handleDateChange"
            >
                <option value="2026-12-13">13 Dec 2026</option>
                <option value="2026-12-14">14 Dec 2026</option>
            </select>

            <p
                v-if="errors.departureDate"
                class="text-danger small"
                role="alert"
            >
                {{ errors.departureDate }}
            </p>
        </div>

        <!-- Departure selection -->
        <fieldset class="mb-3">
            <legend class="form-label">Available departures</legend>

            <p v-if="availableDepartures.length === 0" class="text-muted small">
                No departures are available for this date.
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
                    :disabled="departure.availableSeats < totalSeats"
                    @change="clearError('departureId')"
                />

                <span class="flex-grow-1">
                    <strong class="d-block">
                        {{ departure.startTime }} – {{ departure.endTime }}
                    </strong>

                    <span class="text-muted small">
                        {{ departure.availableSeats - totalSeats }} seats
                        remaining after moving
                    </span>
                </span>

                <span class="badge text-bg-success">
                    {{ departure.availableSeats }} seats available
                </span>
            </label>

            <p v-if="errors.departureId" class="text-danger small" role="alert">
                {{ errors.departureId }}
            </p>
        </fieldset>

        <!-- Reason -->
        <div class="mb-3">
            <label for="move-reason" class="form-label">
                Reason for moving
                <span class="text-danger" aria-hidden="true">*</span>
            </label>

            <select
                id="move-reason"
                v-model="form.reason"
                class="form-select"
                :aria-invalid="!!errors.reason"
                @change="clearError('reason')"
            >
                <option value="">Select a reason</option>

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

        <!-- Internal notes -->
        <div class="mb-4">
            <label for="move-notes" class="form-label">
                Internal notes (optional)
            </label>

            <textarea
                id="move-notes"
                v-model="form.notes"
                class="form-control"
                rows="3"
                maxlength="2000"
                placeholder="Enter additional information..."
            ></textarea>
        </div>

        <!-- Payment summary -->
        <section class="mb-4" aria-labelledby="move-payment-heading">
            <h4 id="move-payment-heading" class="h6 mb-3">Payment summary</h4>

            <dl class="mb-0">
                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        Original booking total
                    </dt>
                    <dd class="mb-0">
                        {{ formatCurrency(booking.payment.total) }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        Deposit already paid
                    </dt>
                    <dd class="mb-0 text-success">
                        {{ formatCurrency(booking.payment.deposit) }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">Remaining balance</dt>
                    <dd class="mb-0">
                        {{ formatCurrency(booking.payment.balance) }}
                    </dd>
                </div>

                <div class="d-flex justify-content-between py-2 gap-3">
                    <dt class="text-muted fw-normal mb-0">
                        Additional payment
                    </dt>
                    <dd class="mb-0">
                        {{ formatCurrency(additionalPayment) }}
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Information -->
        <div
            class="alert alert-success alert-bordered border-start border-success small"
            role="note"
        >
            <i class="ri-check-line me-2" aria-hidden="true"></i>
            Existing deposit and booking price will be retained. Moving is only
            allowed to experiences with the same ticket prices and when enough
            seats are available.
        </div>

        <!-- Send confirmation -->
        <div class="form-check mb-4">
            <input
                id="send-move-confirmation"
                v-model="form.sendConfirmation"
                class="form-check-input"
                type="checkbox"
            />

            <label for="send-move-confirmation" class="form-check-label">
                Send updated booking confirmation and e-ticket to the guest
            </label>
        </div>

        <!-- Current and new departure preview -->
        <div class="border rounded p-3 mb-3">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-5">
                    <span class="text-muted small d-block">Current</span>

                    <strong>{{ booking.experience.name }}</strong>

                    <span class="d-block small">
                        {{ formatDate(booking.experience.departureDate) }},
                        {{ booking.experience.departureTime }}
                    </span>
                </div>

                <div class="col-12 col-md-2 text-center">
                    <i class="ri-arrow-right-line" aria-hidden="true"></i>
                    <span class="visually-hidden">Moves to</span>
                </div>

                <div class="col-12 col-md-5">
                    <span class="text-muted small d-block">New</span>

                    <strong>{{ selectedExperience?.name ?? '—' }}</strong>

                    <span class="d-block small">
                        {{
                            selectedDeparture
                                ? formatDate(selectedDeparture.date)
                                : 'Select departure'
                        }},
                        {{ selectedDeparture?.startTime ?? '—' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Feedback -->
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

            <button type="submit" class="btn btn-primary">
                Confirm &amp; move booking
            </button>
        </div>
    </form>
</template>
