<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BookingActionController from '@/actions/App/Modules/Booking/Http/Controllers/BookingActionController';
import { useBookingFormat } from '@/composables/bookings/useBookingFormat';
import { useTranslations } from '@/composables/useTranslations';
import type { BookingView } from '@/types/booking';

const props = defineProps<{
    booking: BookingView;
}>();

type CancellationType = 'complete' | 'partial';

const { t } = useTranslations();
const { formatMoney } = useBookingFormat();

const cancellationType = ref<CancellationType>(
    props.booking.has_partial_cancellation ? 'complete' : 'partial',
);

const quantities = ref<Record<number, number>>(initialQuantities());
const cancellationSource = ref('guest');
const cancellationReason = ref('');
const error = ref('');

const form = useForm({
    cancellation_type: 'partial' as 'full' | 'partial',
    cancellation_source: 'guest',
    reason: '',
    items: [] as { id: number; quantity: number }[],
});

const sources = computed(() => [
    { value: 'guest', label: t('Guest Request') },
    { value: 'provider', label: t('Operator / Provider') },
    { value: 'weather', label: t('Weather') },
    { value: 'no_show', label: t('No-show') },
    { value: 'other', label: t('Other') },
]);

const alwaysRefunded = computed(() =>
    ['provider', 'weather'].includes(cancellationSource.value),
);

const refundable = computed(
    () => props.booking.within_free_period || alwaysRefunded.value,
);

const depositPercentage = computed(() => {
    if (props.booking.deposit_percentage !== null) {
        return props.booking.deposit_percentage;
    }

    if (props.booking.payment.total <= 0) {
        return 0;
    }

    return Math.round(
        (props.booking.payment.deposit / props.booking.payment.total) * 100,
    );
});

const originalTotal = computed(() => props.booking.payment.total);
const originallyPaidDeposit = computed(() => props.booking.payment.deposit);

/**
 * Build the cancel quantity map from the current ticket remainders.
 */
function initialQuantities(): Record<number, number> {
    const next: Record<number, number> = {};

    for (const item of props.booking.experience.items) {
        next[item.id] =
            cancellationType.value === 'complete' ? item.remaining : 0;
    }

    return next;
}

const cancelledTicketValue = computed(() =>
    props.booking.experience.items.reduce(
        (sum, item) => sum + (quantities.value[item.id] ?? 0) * item.unit_price,
        0,
    ),
);

const cancelledDeposit = computed(() =>
    props.booking.experience.items.reduce((sum, item) => {
        const quantity = quantities.value[item.id] ?? 0;

        if (item.quantity <= 0) {
            return sum;
        }

        return sum + (item.deposit_allocated * quantity) / item.quantity;
    }, 0),
);

const adjustedBookingValue = computed(
    () => originalTotal.value - cancelledTicketValue.value,
);

const depositForRemainingTickets = computed(() =>
    props.booking.experience.items.reduce((sum, item) => {
        const remaining = item.remaining - (quantities.value[item.id] ?? 0);

        if (item.quantity <= 0) {
            return sum;
        }

        return sum + (item.deposit_allocated * remaining) / item.quantity;
    }, 0),
);

const depositRefund = computed(() =>
    refundable.value ? Math.max(0, cancelledDeposit.value) : 0,
);

const adjustedRemainingBalance = computed(() =>
    Math.max(0, adjustedBookingValue.value - depositForRemainingTickets.value),
);

const totalCancelledTickets = computed(() =>
    Object.values(quantities.value).reduce(
        (sum, quantity) => sum + quantity,
        0,
    ),
);

const remainingTickets = computed(() =>
    props.booking.experience.items.reduce(
        (sum, item) => sum + item.remaining - (quantities.value[item.id] ?? 0),
        0,
    ),
);

const bookingStatus = computed(() => {
    if (remainingTickets.value === 0 && totalCancelledTickets.value > 0) {
        return t('Cancelled');
    }

    if (totalCancelledTickets.value > 0) {
        return t('Partially Cancelled');
    }

    return t('Confirmed');
});

/**
 * Format an amount in the booking currency.
 */
const formatCurrency = (amount: number): string =>
    formatMoney(amount, props.booking.currency);

/**
 * Switch between cancelling every remaining ticket and selected quantities.
 */
const updateCancellationType = (type: CancellationType): void => {
    if (type === 'partial' && props.booking.has_partial_cancellation) {
        return;
    }

    cancellationType.value = type;
    quantities.value = initialQuantities();
};

/**
 * Restore the cancellation form.
 */
const resetForm = (): void => {
    cancellationType.value = props.booking.has_partial_cancellation
        ? 'complete'
        : 'partial';
    quantities.value = initialQuantities();
    cancellationSource.value = 'guest';
    cancellationReason.value = '';
    error.value = '';
    form.clearErrors();
};

/**
 * Submit the cancellation with the selected ticket quantities.
 */
const confirmCancellation = (): void => {
    if (!totalCancelledTickets.value) {
        error.value = t('Please select at least one ticket to cancel.');
        return;
    }

    if (!cancellationReason.value.trim()) {
        error.value = t('Please enter a reason for cancellation.');
        return;
    }

    error.value = '';

    const full =
        cancellationType.value === 'complete' || remainingTickets.value === 0;

    form.cancellation_type = full ? 'full' : 'partial';
    form.cancellation_source = cancellationSource.value;
    form.reason = cancellationReason.value.trim();
    form.items = props.booking.experience.items.map((item) => ({
        id: item.id,
        quantity: quantities.value[item.id] ?? 0,
    }));

    form.post(BookingActionController.cancel.url(props.booking.id), {
        preserveScroll: true,
        onError: () => {
            error.value =
                form.errors.reason ??
                form.errors.cancellation_type ??
                form.errors.items ??
                t('Please enter a reason for cancellation.');
        },
    });
};
</script>

<template>
    <div class="cancel-booking-form">
        <div class="mb-3">
            <h6 class="mb-1">{{ t('Cancel Booking') }}</h6>
            <p class="text-muted mb-0">
                {{ t('Booking Reference') }}: {{ booking.reference }}
            </p>
        </div>

        <div class="mb-3">
            <label class="form-label">{{ t('Cancellation Method') }}</label>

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
                            <strong class="d-block">
                                {{ t('Complete Cancellation') }}
                            </strong>
                            <small class="text-muted">
                                {{ t('Cancel all tickets for this booking.') }}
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
                            'opacity-50': booking.has_partial_cancellation,
                        }"
                    >
                        <input
                            type="radio"
                            name="cancellation-type"
                            value="partial"
                            :disabled="booking.has_partial_cancellation"
                            :checked="cancellationType === 'partial'"
                            @change="updateCancellationType('partial')"
                        />

                        <span>
                            <strong class="d-block">
                                {{ t('Partial Cancellation') }}
                            </strong>
                            <small class="text-muted">
                                {{
                                    t(
                                        'Cancel selected ticket quantities and keep the remaining tickets.',
                                    )
                                }}
                            </small>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <div class="table-responsive mb-3">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>{{ t('Ticket Type') }}</th>
                        <th class="text-center">{{ t('Originally') }}</th>
                        <th class="text-center">{{ t('Cancel') }}</th>
                        <th class="text-end">{{ t('Remaining') }}</th>
                    </tr>
                </thead>

                <tbody>
                    <tr v-for="item in booking.experience.items" :key="item.id">
                        <td>
                            {{ item.name }} ({{
                                formatCurrency(item.unit_price)
                            }})
                        </td>

                        <td class="text-center">{{ item.quantity }}</td>

                        <td>
                            <select
                                v-model.number="quantities[item.id]"
                                class="form-select"
                                :disabled="cancellationType === 'complete'"
                                :aria-label="t('Number Of Tickets To Cancel')"
                            >
                                <option
                                    v-for="quantity in item.remaining + 1"
                                    :key="quantity - 1"
                                    :value="quantity - 1"
                                >
                                    {{ quantity - 1 }}
                                </option>
                            </select>
                        </td>

                        <td class="text-end">
                            {{ item.remaining - (quantities[item.id] ?? 0) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="deposit-percentage" class="form-label">
                    {{ t('Original Down Payment Amount') }}
                </label>

                <div class="input-group">
                    <input
                        id="deposit-percentage"
                        :value="depositPercentage"
                        type="number"
                        class="form-control"
                        readonly
                        disabled
                    />
                    <span class="input-group-text">%</span>
                </div>
            </div>

            <fieldset class="col-md-6">
                <legend class="form-label">
                    {{ t('Within The Free Cancellation Period?') }}
                </legend>

                <div class="d-flex gap-3">
                    <label>
                        <input
                            type="radio"
                            :checked="booking.within_free_period"
                            disabled
                        />
                        {{ t('Yes') }}
                    </label>

                    <label>
                        <input
                            type="radio"
                            :checked="!booking.within_free_period"
                            disabled
                        />
                        {{ t('No') }}
                    </label>
                </div>
            </fieldset>
        </div>

        <div class="mb-3">
            <label for="cancellation-source" class="form-label">
                {{ t('Cancellation Source') }}
            </label>
            <select
                id="cancellation-source"
                v-model="cancellationSource"
                class="form-select"
            >
                <option
                    v-for="source in sources"
                    :key="source.value"
                    :value="source.value"
                >
                    {{ source.label }}
                </option>
            </select>
        </div>

        <h6 class="mb-3">{{ t('Cancellation Overview') }}</h6>

        <dl class="mb-3">
            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">
                    {{ t('Original Booking Value') }}
                </dt>
                <dd class="fw-semibold">{{ formatCurrency(originalTotal) }}</dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">
                    {{ t('Originally Paid Deposit') }}
                </dt>
                <dd>{{ formatCurrency(originallyPaidDeposit) }}</dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">
                    {{ t('Value Of Cancelled Tickets') }}
                </dt>
                <dd>{{ formatCurrency(cancelledTicketValue) }}</dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">
                    {{ t('Adjusted Booking Value') }}
                </dt>
                <dd class="fw-semibold">
                    {{ formatCurrency(adjustedBookingValue) }}
                </dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">
                    {{ t('Deposit For Remaining Tickets') }}
                </dt>
                <dd>{{ formatCurrency(depositForRemainingTickets) }}</dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">{{ t('Deposit Refund') }}</dt>
                <dd class="text-success">
                    {{ formatCurrency(depositRefund) }}
                </dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">
                    {{ t('Adjusted Remaining Balance Before Boarding') }}
                </dt>
                <dd class="fw-semibold">
                    {{ formatCurrency(adjustedRemainingBalance) }}
                </dd>
            </div>

            <div class="d-flex justify-content-between mb-2">
                <dt class="text-muted fw-normal">
                    {{ t('Available Spaces') }}
                </dt>
                <dd>
                    <span class="badge bg-success-subtle text-success">
                        {{ totalCancelledTickets }} {{ t('places') }}
                    </span>
                </dd>
            </div>

            <div class="d-flex justify-content-between">
                <dt class="text-muted fw-normal">{{ t('Booking Status') }}</dt>
                <dd>
                    <span class="badge bg-success-subtle text-success">
                        {{ bookingStatus }}
                    </span>
                </dd>
            </div>
        </dl>

        <div class="mb-3">
            <label for="cancellation-reason" class="form-label">
                {{ t('Reason For Cancellation') }}
                <span class="text-danger">*</span>
            </label>

            <textarea
                id="cancellation-reason"
                v-model="cancellationReason"
                class="form-control"
                rows="4"
                :placeholder="t('Enter reason for cancellation...')"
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

        <div
            class="d-flex justify-content-end gap-2 border-top border-dashed pt-3"
        >
            <button type="button" class="btn btn-default" @click="resetForm">
                {{ t('Reset') }}
            </button>

            <button
                type="button"
                class="btn btn-primary"
                :disabled="form.processing"
                @click="confirmCancellation"
            >
                {{ t('Confirm Cancellation') }}
            </button>
        </div>
    </div>
</template>
