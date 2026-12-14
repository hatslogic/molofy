<script setup lang="ts">
import { ref, onUnmounted } from 'vue';

const props = defineProps<{
    booking: {
        reference: string;
        guest: {
            firstName: string;
            lastName: string;
        };
        experience: {
            name: string;
        };
        passengers: {
            adults: number;
            children: number;
        };
        boarding: {
            status: string;
            checkedInAt: string | null;
        };
    };
}>();

const reason = ref('');
const internalNotes = ref('');
const error = ref('');
const showSuccess = ref(false);

let successTimer: ReturnType<typeof setTimeout> | undefined;

const totalPassengers =
    props.booking.passengers.adults + props.booking.passengers.children;

const reasonOptions = [
    { value: 'checked_in_by_mistake', label: 'Checked in by mistake' },
    {
        value: 'guest_left_boarding_area',
        label: 'Guest has left boarding area',
    },
    { value: 'incorrect_booking_scanned', label: 'Incorrect booking scanned' },
    { value: 'miscellaneous', label: 'Miscellaneous' },
];

function formatDate(date: string | null) {
    if (!date) return 'Not available';

    return new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(date));
}

function resetForm() {
    reason.value = '';
    internalNotes.value = '';
    error.value = '';
    showSuccess.value = false;
}

function confirmCancellation() {
    if (!reason.value) {
        error.value = 'Please select a reason for cancelling the check-in.';
        return;
    }

    error.value = '';
    showSuccess.value = true;

    if (successTimer) {
        clearTimeout(successTimer);
    }

    successTimer = setTimeout(() => {
        showSuccess.value = false;
    }, 3000);
}

onUnmounted(() => {
    if (successTimer) {
        clearTimeout(successTimer);
    }
});
</script>

<template>
    <div class="cancel-checkin-form">
        <!-- Form heading -->
        <div class="mb-3">
            <h6 class="mb-1">Cancel check-in</h6>
            <p class="text-muted mb-0">Booking #{{ booking.reference }}</p>
        </div>

        <p class="mb-3">
            Are you sure you want to cancel the check-in for this booking?
        </p>

        <!-- Booking summary -->
        <dl class="row mb-3">
            <dt class="col-5 col-md-4 text-muted fw-normal">Main guest</dt>
            <dd class="col-7 col-md-8 text-end">
                {{ booking.guest.firstName }} {{ booking.guest.lastName }}
            </dd>

            <dt class="col-5 col-md-4 text-muted fw-normal">Experience</dt>
            <dd class="col-7 col-md-8 text-end">
                {{ booking.experience.name }}
            </dd>

            <dt class="col-5 col-md-4 text-muted fw-normal">Passengers</dt>
            <dd class="col-7 col-md-8 text-end">
                {{ booking.passengers.adults }} adults,
                {{ booking.passengers.children }} children
            </dd>

            <dt class="col-5 col-md-4 text-muted fw-normal">
                Total passengers
            </dt>
            <dd class="col-7 col-md-8 text-end">
                {{ totalPassengers }}
            </dd>

            <dt class="col-5 col-md-4 text-muted fw-normal">Checked in on</dt>
            <dd class="col-7 col-md-8 text-end">
                {{ formatDate(booking.boarding.checkedInAt) }}
            </dd>
        </dl>

        <!-- Reason -->
        <div class="mb-3">
            <label for="checkin-cancel-reason" class="form-label">
                Reason for reversal <span class="text-danger">*</span>
            </label>

            <select
                id="checkin-cancel-reason"
                v-model="reason"
                class="form-select"
                :aria-invalid="!!error"
                :aria-describedby="error ? 'checkin-reason-error' : undefined"
                @change="error = ''"
            >
                <option value="" disabled>Select reason</option>

                <option
                    v-for="option in reasonOptions"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>

            <div
                v-if="error"
                id="checkin-reason-error"
                class="text-danger small mt-1"
                role="alert"
            >
                {{ error }}
            </div>
        </div>

        <!-- Optional internal notes -->
        <div class="mb-3">
            <label for="checkin-cancel-notes" class="form-label">
                Internal notes (optional)
            </label>

            <textarea
                id="checkin-cancel-notes"
                v-model="internalNotes"
                class="form-control"
                rows="3"
                placeholder="Enter additional information..."
            ></textarea>
        </div>

        <!-- Notice -->
        <div
            class="alert alert-warning alert-bordered border-start border-warning mb-3"
            role="note"
        >
            <div class="d-flex gap-2">
                <i class="ri-alert-line" aria-hidden="true"></i>

                <div>
                    <strong>Notice</strong>
                    <p class="mb-0">
                        Check-in is cancelled for all {{ totalPassengers }}
                        passengers. The QR ticket can be scanned again. Booking
                        and payment details remain unchanged.
                    </p>
                </div>
            </div>
        </div>

        <!-- Success message -->
        <div
            v-if="showSuccess"
            class="alert alert-success alert-bordered border-start border-success"
            role="status"
            aria-live="polite"
        >
            Check-in cancellation confirmed successfully.
            <small class="d-block">
                This is a frontend demonstration. The booking status has not
                actually been changed.
            </small>
        </div>

        <!-- Form actions -->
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
                Confirm check-in cancellation
            </button>
        </div>
    </div>
</template>
