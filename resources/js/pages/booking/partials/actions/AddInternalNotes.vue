<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useTranslations } from '@/composables/useTranslations';
import BookingActionController from '@/actions/App/Modules/Booking/Http/Controllers/BookingActionController';
import type { BookingView } from '@/types/booking';

const props = defineProps<{
    booking: BookingView;
}>();

const { t } = useTranslations();

const form = useForm({ note: '' });

/**
 * Save the internal note through the booking endpoint.
 */
const saveNote = (): void => {
    form.post(BookingActionController.storeNote.url(props.booking.id), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

/**
 * Clear the note field and validation errors.
 */
const resetNote = (): void => {
    form.reset();
    form.clearErrors();
};
</script>

<template>
    <div class="booking-notes-form">
        <div class="mb-3">
            <h6 class="mb-1">{{ t('Add Internal Notes') }}</h6>
            <p class="text-muted mb-0">
                {{ props.booking.reference }}
            </p>
        </div>

        <div class="mb-3">
            <label for="internal-note" class="form-label">
                {{ t('Internal Note') }}
                <span class="text-danger">*</span>
            </label>

            <textarea
                id="internal-note"
                v-model="form.note"
                class="form-control"
                rows="5"
                :placeholder="t('Enter your internal note...')"
                :aria-invalid="!!form.errors.note"
                :aria-describedby="
                    form.errors.note ? 'internal-note-error' : undefined
                "
            ></textarea>

            <div
                v-if="form.errors.note"
                id="internal-note-error"
                class="text-danger small mt-1"
                role="alert"
            >
                {{ form.errors.note }}
            </div>
        </div>

        <div
            class="d-flex justify-content-end gap-2 border-top border-dashed pt-3"
        >
            <button type="button" class="btn btn-default" @click="resetNote">
                {{ t('Reset') }}
            </button>

            <button
                type="button"
                class="btn btn-primary"
                :disabled="form.processing"
                @click="saveNote"
            >
                {{ t('Save Note') }}
            </button>
        </div>

        <div v-if="booking.notes.length" class="mt-4">
            <h6 class="mb-3">{{ t('Previous Notes') }}</h6>

            <div
                v-for="savedNote in booking.notes"
                :key="savedNote.id"
                class="border rounded p-3 mb-2"
            >
                <p class="mb-2">{{ savedNote.note }}</p>

                <small class="text-muted">
                    {{ savedNote.author }}
                </small>
            </div>
        </div>
    </div>
</template>
