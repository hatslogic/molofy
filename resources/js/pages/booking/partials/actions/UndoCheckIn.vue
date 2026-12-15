<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import BookingActionController from '@/actions/App/Modules/Booking/Http/Controllers/BookingActionController';
import { useTranslations } from '@/composables/useTranslations';
import type { BookingView } from '@/types/booking';

const props = defineProps<{
    booking: BookingView;
}>();

const { t } = useTranslations();

const form = useForm({ reason: '', note: '' });

const totalPassengers = computed(
    () => props.booking.passengers.adults + props.booking.passengers.children,
);

const reasonOptions = computed(() => [
    { value: 'checked_in_by_mistake', label: t('Checked in by mistake') },
    {
        value: 'guest_left_boarding_area',
        label: t('Guest has left boarding area'),
    },
    {
        value: 'incorrect_booking_scanned',
        label: t('Incorrect booking scanned'),
    },
    { value: 'miscellaneous', label: t('Miscellaneous') },
]);

/**
 * Cancel the check-in with the selected reason and optional note.
 */
const confirmCancellation = (): void => {
    if (!form.reason) {
        form.setError(
            'reason',
            t('Please select a reason for cancelling the check-in.'),
        );
        return;
    }

    const selected = reasonOptions.value.find(
        (option) => option.value === form.reason,
    );

    form.transform((data) => ({
        reason: selected?.label ?? data.reason,
        note: data.note,
    })).post(BookingActionController.cancelCheckIn.url(props.booking.id), {
        preserveScroll: true,
    });
};

/**
 * Clear the check-in form.
 */
const resetForm = (): void => {
    form.reset();
    form.clearErrors();
};
</script>

<template>
    <div class="cancel-checkin-form">
        <div class="mb-3">
            <h6 class="mb-1">{{ t('Cancel check-in') }}</h6>
            <p class="text-muted mb-0">
                {{ t('Booking') }} #{{ booking.reference }}
            </p>
        </div>

        <p class="mb-3">
            {{
                t(
                    'Are you sure you want to cancel the check-in for this booking?',
                )
            }}
        </p>

        <dl class="row mb-3">
            <dt class="col-5 col-md-4 text-muted fw-normal">
                {{ t('Main guest') }}
            </dt>
            <dd class="col-7 col-md-8 text-end">
                {{ booking.guest.firstName }} {{ booking.guest.lastName }}
            </dd>

            <dt class="col-5 col-md-4 text-muted fw-normal">
                {{ t('Experience') }}
            </dt>
            <dd class="col-7 col-md-8 text-end">
                {{ booking.experience.name }}
            </dd>

            <dt class="col-5 col-md-4 text-muted fw-normal">
                {{ t('Passengers') }}
            </dt>
            <dd class="col-7 col-md-8 text-end">
                {{ booking.passengers.adults }} {{ t('adults') }},
                {{ booking.passengers.children }} {{ t('children') }}
            </dd>

            <dt class="col-5 col-md-4 text-muted fw-normal">
                {{ t('Total passengers') }}
            </dt>
            <dd class="col-7 col-md-8 text-end">
                {{ totalPassengers }}
            </dd>

            <dt class="col-5 col-md-4 text-muted fw-normal">
                {{ t('Checked in on') }}
            </dt>
            <dd class="col-7 col-md-8 text-end">
                {{ booking.boarding.checkedInAt || t('Not available') }}
            </dd>
        </dl>

        <div class="mb-3">
            <label for="checkin-cancel-reason" class="form-label">
                {{ t('Reason for reversal') }}
                <span class="text-danger">*</span>
            </label>

            <select
                id="checkin-cancel-reason"
                v-model="form.reason"
                class="form-select"
                :aria-invalid="!!form.errors.reason"
                :aria-describedby="
                    form.errors.reason ? 'checkin-reason-error' : undefined
                "
                @change="form.clearErrors('reason')"
            >
                <option value="" disabled>{{ t('Select reason') }}</option>

                <option
                    v-for="option in reasonOptions"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>

            <div
                v-if="form.errors.reason"
                id="checkin-reason-error"
                class="text-danger small mt-1"
                role="alert"
            >
                {{ form.errors.reason }}
            </div>
        </div>

        <div class="mb-3">
            <label for="checkin-cancel-notes" class="form-label">
                {{ t('Internal notes (optional)') }}
            </label>

            <textarea
                id="checkin-cancel-notes"
                v-model="form.note"
                class="form-control"
                rows="3"
                :placeholder="t('Enter additional information...')"
            ></textarea>
        </div>

        <div
            class="alert alert-warning alert-bordered border-start border-warning mb-3"
            role="note"
        >
            <div class="d-flex gap-2">
                <i class="ri-alert-line" aria-hidden="true"></i>

                <div>
                    <strong>{{ t('Notice') }}</strong>
                    <p class="mb-0">
                        {{
                            t(
                                'Check-in is cancelled for all :count passengers. The QR ticket can be scanned again. Booking and payment details remain unchanged.',
                                { count: totalPassengers },
                            )
                        }}
                    </p>
                </div>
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
                {{ t('Confirm check-in cancellation') }}
            </button>
        </div>
    </div>
</template>
