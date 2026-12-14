<script setup lang="ts">
import { computed, ref } from 'vue';

const props = defineProps<{
    booking: {
        reference: string;
        payment: {
            total: number;
            deposit: number;
            balance: number;
        };
        passengers: {
            adults: number;
            children: number;
        };
        experience: {
            adultPrice: number;
            childPrice: number;
        };
    };
}>();

type CancellationType = 'complete' | 'partial';

const cancellationType = ref<CancellationType>('partial');

const adultsToCancel = ref(0);
const childrenToCancel = ref(0);

const depositPercentage = ref(10);
const freeCancellation = ref(true);

const cancellationReason = ref('');
const error = ref('');
const showSuccess = ref(false);

const originalAdults = props.booking.passengers.adults;
const originalChildren = props.booking.passengers.children;

const originalTotal = computed(() => props.booking.payment.total);
const originallyPaidDeposit = computed(() => props.booking.payment.deposit);

const remainingAdults = computed(() => originalAdults - adultsToCancel.value);

const remainingChildren = computed(
    () => originalChildren - childrenToCancel.value,
);

const cancelledTicketValue = computed(
    () =>
        adultsToCancel.value * props.booking.experience.adultPrice +
        childrenToCancel.value * props.booking.experience.childPrice,
);

const adjustedBookingValue = computed(
    () => originalTotal.value - cancelledTicketValue.value,
);

const depositForRemainingTickets = computed(
    () => adjustedBookingValue.value * (depositPercentage.value / 100),
);

const depositRefund = computed(() => {
    if (!freeCancellation.value) return 0;

    return Math.max(
        0,
        originallyPaidDeposit.value - depositForRemainingTickets.value,
    );
});

const adjustedRemainingBalance = computed(() =>
    Math.max(0, adjustedBookingValue.value - depositForRemainingTickets.value),
);

const totalCancelledTickets = computed(
    () => adultsToCancel.value + childrenToCancel.value,
);

const availableSpaces = computed(() => totalCancelledTickets.value);

const bookingStatus = computed(() => {
    if (remainingAdults.value === 0 && remainingChildren.value === 0) {
        return 'Cancelled';
    }

    if (totalCancelledTickets.value > 0) {
        return 'Partially cancelled';
    }

    return 'Confirmed';
});

const reasonOptions = [
    { value: 'guest_request', label: 'Guest request' },
    { value: 'weather', label: 'Weather conditions' },
    { value: 'operator_request', label: 'Operator request' },
    { value: 'operational', label: 'Operational reasons' },
    { value: 'other', label: 'Other' },
];

function formatCurrency(amount: number) {
    return new Intl.NumberFormat('en-DE', {
        style: 'currency',
        currency: 'EUR',
    }).format(amount);
}

function updateCancellationType(type: CancellationType) {
    cancellationType.value = type;

    if (type === 'complete') {
        adultsToCancel.value = originalAdults;
        childrenToCancel.value = originalChildren;
    } else {
        adultsToCancel.value = 0;
        childrenToCancel.value = 0;
    }
}

function resetForm() {
    cancellationType.value = 'partial';
    adultsToCancel.value = 0;
    childrenToCancel.value = 0;
    depositPercentage.value = 10;
    freeCancellation.value = true;
    cancellationReason.value = '';
    error.value = '';
    showSuccess.value = false;
}

function confirmCancellation() {
    if (!totalCancelledTickets.value) {
        error.value = 'Please select at least one ticket to cancel.';
        return;
    }

    if (!cancellationReason.value.trim()) {
        error.value = 'Please enter a reason for cancellation.';
        return;
    }

    error.value = '';
    showSuccess.value = true;
}
</script>

<template>
    <div class="cancel-booking-form">
        <!-- Heading -->
        <div class="mb-3">
            <h6 class="mb-1">Cancel booking</h6>
            <p class="text-muted mb-0">
                Booking reference: {{ booking.reference }}
            </p>
        </div>

        <!-- Cancellation method -->
        <div class="mb-3">
            <label class="form-label">Cancellation method</label>

            <div class="row g-2">
                <div class="col-md-6">
                    <label
                        class="border rounded p-3 d-flex gap-2 h-100"
                        :class="{
                            'border-primary bg-light':
                                cancellationType === 'complete',
                        }"
                    >
                        <input
                            type="radio"
                            name="cancellation-type"
                            value="complete"
                            :checked="cancellationType === 'complete'"
                            @change="updateCancellationType('complete')"
                        />

                        <span>
                            <strong class="d-block"
                                >Complete cancellation</strong
                            >
                            <small class="text-muted">
                                Cancel all tickets for this booking.
                            </small>
                        </span>
                    </label>
                </div>

                <div class="col-md-6">
                    <label
                        class="border rounded p-3 d-flex gap-2 h-100"
                        :class="{
                            'border-primary bg-light':
                                cancellationType === 'partial',
                        }"
                    >
                        <input
                            type="radio"
                            name="cancellation-type"
                            value="partial"
                            :checked="cancellationType === 'partial'"
                            @change="updateCancellationType('partial')"
                        />

                        <span>
                            <strong class="d-block"
                                >Partial cancellation</strong
                            >
                            <small class="text-muted">
                                Cancel selected ticket quantities and keep the
                                remaining tickets.
                            </small>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <p class="text-muted small">
            Example prices and deposit amounts. Change the quantities to
            simulate a cancellation.
        </p>

        <!-- Ticket quantities -->
        <div class="table-responsive mb-3">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Ticket type</th>
                        <th class="text-center">Originally</th>
                        <th class="text-center">Cancel</th>
                        <th class="text-end">Remaining</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>
                            Adults ({{
                                formatCurrency(booking.experience.adultPrice)
                            }})
                        </td>

                        <td class="text-center">{{ originalAdults }}</td>

                        <td>
                            <select
                                v-model.number="adultsToCancel"
                                class="form-select"
                                :disabled="cancellationType === 'complete'"
                                aria-label="Number of adult tickets to cancel"
                            >
                                <option
                                    v-for="quantity in originalAdults + 1"
                                    :key="quantity - 1"
                                    :value="quantity - 1"
                                >
                                    {{ quantity - 1 }}
                                </option>
                            </select>
                        </td>

                        <td class="text-end">{{ remainingAdults }}</td>
                    </tr>

                    <tr>
                        <td>
                            Children ({{
                                formatCurrency(booking.experience.childPrice)
                            }})
                        </td>

                        <td class="text-center">{{ originalChildren }}</td>

                        <td>
                            <select
                                v-model.number="childrenToCancel"
                                class="form-select"
                                :disabled="cancellationType === 'complete'"
                                aria-label="Number of child tickets to cancel"
                            >
                                <option
                                    v-for="quantity in originalChildren + 1"
                                    :key="quantity - 1"
                                    :value="quantity - 1"
                                >
                                    {{ quantity - 1 }}
                                </option>
                            </select>
                        </td>

                        <td class="text-end">{{ remainingChildren }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Deposit settings -->
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="deposit-percentage" class="form-label">
                    Original down payment amount
                </label>

                <div class="input-group">
                    <input
                        id="deposit-percentage"
                        v-model.number="depositPercentage"
                        type="number"
                        min="0"
                        max="100"
                        class="form-control"
                    />
                    <span class="input-group-text">%</span>
                </div>
            </div>

            <fieldset class="col-md-6">
                <legend class="form-label">
                    Within the free cancellation period?
                </legend>

                <div class="d-flex gap-3">
                    <label>
                        <input
                            v-model="freeCancellation"
                            type="radio"
                            :value="true"
                        />
                        Yes
                    </label>

                    <label>
                        <input
                            v-model="freeCancellation"
                            type="radio"
                            :value="false"
                        />
                        No
                    </label>
                </div>
            </fieldset>
        </div>

        <!-- Cancellation overview -->
        <h6 class="mb-3">Cancellation overview</h6>

        <dl class="mb-3">
            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">Original booking value</dt>
                <dd class="fw-semibold">{{ formatCurrency(originalTotal) }}</dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">Originally paid deposit</dt>
                <dd>{{ formatCurrency(originallyPaidDeposit) }}</dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">Value of cancelled tickets</dt>
                <dd>{{ formatCurrency(cancelledTicketValue) }}</dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">Adjusted booking value</dt>
                <dd class="fw-semibold">
                    {{ formatCurrency(adjustedBookingValue) }}
                </dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">
                    Deposit for remaining tickets
                </dt>
                <dd>{{ formatCurrency(depositForRemainingTickets) }}</dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">Deposit refund</dt>
                <dd class="text-success">
                    {{ formatCurrency(depositRefund) }}
                </dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">
                    Adjusted remaining balance before boarding
                </dt>
                <dd class="fw-semibold">
                    {{ formatCurrency(adjustedRemainingBalance) }}
                </dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">Available spaces</dt>
                <dd>
                    <span class="badge bg-success-subtle text-success">
                        {{ availableSpaces }} places
                    </span>
                </dd>
            </div>

            <div class="d-flex justify-content-between">
                <dt class="text-muted fw-normal">Booking status</dt>
                <dd>
                    <span class="badge bg-success-subtle text-success">
                        {{ bookingStatus }}
                    </span>
                </dd>
            </div>
        </dl>

        <!-- Cancellation reason -->
        <div class="mb-3">
            <label for="cancellation-reason" class="form-label">
                Reason for cancellation <span class="text-danger">*</span>
            </label>

            <textarea
                id="cancellation-reason"
                v-model="cancellationReason"
                class="form-control"
                rows="4"
                placeholder="Enter reason for cancellation..."
                :aria-invalid="!!error"
                :aria-describedby="error ? 'cancellation-error' : undefined"
            ></textarea>

            <div
                v-if="error"
                id="cancellation-error"
                class="text-danger small mt-1"
                role="alert"
            >
                {{ error }}
            </div>
        </div>

        <!-- Success message -->
        <div
            v-if="showSuccess"
            class="alert alert-success alert-bordered border-start border-success"
            role="status"
            aria-live="polite"
        >
            Cancellation confirmed successfully.
            <small class="d-block">
                Frontend demonstration only. No actual cancellation or refund
                has occurred.
            </small>
        </div>

        <!-- Actions -->
        <div
            class="d-flex justify-content-end gap-2 border-top border-dashed pt-3"
        >
            <button type="button" class="btn btn-default" @click="resetForm">
                Reset
            </button>

            <button
                type="button"
                class="btn btn-primary"
                @click="confirmCancellation"
            >
                Confirm cancellation
            </button>
        </div>
    </div>
</template>
