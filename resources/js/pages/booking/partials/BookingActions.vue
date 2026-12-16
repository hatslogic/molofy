<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { useConfirm } from '@/composables/useConfirm';
import { useTranslations } from '@/composables/useTranslations';

import AddInternalNotes from '@/pages/booking/partials/actions/AddInternalNotes.vue';
import CancelBooking from '@/pages/booking/partials/actions/CancelBooking.vue';
import EditGuestDetails from '@/pages/booking/partials/actions/EditGuestDetails.vue';
import MoveBooking from '@/pages/booking/partials/actions/MoveBooking.vue';
import UndoCheckIn from '@/pages/booking/partials/actions/UndoCheckIn.vue';
import BookingActionAccordion from '@/theme/components/booking/BookingActionAccordion.vue';

import BookingActionController from '@/actions/App/Modules/Booking/Http/Controllers/BookingActionController';

import type { BookingView } from '@/types/booking';

const props = defineProps<{
    booking: BookingView;
}>();

const page = usePage();
const { t } = useTranslations();
const { confirm } = useConfirm();

/**
 * Check whether the authenticated user has the given permission.
 */
const can = (permission: string): boolean =>
    page.props.auth.permissions.includes(permission);

const canEdit = computed(() => can('Bookings Edit'));
const canCancel = computed(() => can('Bookings Cancel'));

/**
 * Send one guest confirmation email again after confirmation.
 */
const resendConfirmation = async (type: 'first' | 'second'): Promise<void> => {
    const confirmed = await confirm({
        title: t('Send email'),
        message:
            type === 'first'
                ? t('Send the first booking confirmation to the guest again?')
                : t(
                      'Send the second confirmation with the meeting point to the guest again?',
                  ),
        confirmText: t('Send'),
    });

    if (!confirmed) {
        return;
    }

    router.post(
        BookingActionController.resendConfirmation.url(props.booking.id),
        { type },
        { preserveScroll: true },
    );
};

/**
 * Send the operator booking email again after confirmation.
 */
const resendOperatorEmail = async (): Promise<void> => {
    const confirmed = await confirm({
        title: t('Send email'),
        message: t('Send the booking email to the operator again?'),
        confirmText: t('Send'),
    });

    if (!confirmed) {
        return;
    }

    router.post(
        BookingActionController.resendOperatorEmail.url(props.booking.id),
        {},
        { preserveScroll: true },
    );
};
</script>

<template>
    <section aria-labelledby="booking-actions-heading">
        <h2 id="booking-actions-heading" class="h5 mb-3">
            {{ t('Booking actions') }}
        </h2>

        <BookingActionAccordion
            v-if="canEdit"
            :title="t('Edit guest contact details')"
            :subtitle="t('Update name, email, and phone')"
            icon="edit-line"
            icon-class="bg-primary-subtle text-primary"
        >
            <EditGuestDetails :booking="booking" />
        </BookingActionAccordion>

        <BookingActionAccordion
            v-if="canEdit && booking.abilities.can_move"
            :title="t('Move booking to another departure')"
            :subtitle="t('Same ticket prices, another departure')"
            icon="calendar-line"
            icon-class="bg-info-subtle text-info"
        >
            <MoveBooking :booking="booking" />
        </BookingActionAccordion>

        <BookingActionAccordion
            v-if="canEdit && booking.abilities.can_resend"
            :title="t('Resend first confirmation')"
            :subtitle="t('Send the confirmation email again')"
            icon="mail-line"
            icon-class="bg-success-subtle text-success"
            :expandable="false"
            :on-header-click="() => resendConfirmation('first')"
        />

        <BookingActionAccordion
            v-if="canEdit && booking.abilities.can_resend"
            :title="t('Resend second confirmation')"
            :subtitle="t('Send the meeting point email again')"
            icon="mail-line"
            icon-class="bg-success-subtle text-success"
            :expandable="false"
            :on-header-click="() => resendConfirmation('second')"
        />

        <BookingActionAccordion
            v-if="canEdit && booking.abilities.can_resend"
            :title="t('Resend booking email to operator')"
            :subtitle="t('Notify the operator again')"
            icon="send-plane-line"
            icon-class="bg-purple-subtle text-purple"
            :expandable="false"
            :on-header-click="resendOperatorEmail"
        />

        <BookingActionAccordion
            v-if="canEdit"
            :title="t('Add internal notes')"
            :subtitle="t('Visible to staff only')"
            icon="sticky-note-line"
            icon-class="bg-warning-subtle text-warning"
        >
            <AddInternalNotes :booking="booking" />
        </BookingActionAccordion>

        <BookingActionAccordion
            v-if="canEdit && booking.abilities.can_cancel_check_in"
            :title="t('Cancel check-in')"
            :subtitle="t('Clear boarding without changing payment')"
            icon="arrow-go-back-line"
            icon-class="bg-secondary-subtle text-secondary"
        >
            <UndoCheckIn :booking="booking" />
        </BookingActionAccordion>

        <BookingActionAccordion
            v-if="canCancel && booking.abilities.can_cancel"
            :title="t('Cancel booking and process refund')"
            :subtitle="t('Cancel tickets and preview the refund')"
            icon="close-circle-line"
            icon-class="bg-danger-subtle text-danger"
        >
            <CancelBooking :booking="booking" />
        </BookingActionAccordion>
    </section>
</template>
