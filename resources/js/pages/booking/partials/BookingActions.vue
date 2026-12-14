<script setup lang="ts">
import BookingActionAccordion from '@/theme/components/booking/BookingActionAccordion.vue';
import EditGuestDetails from '@/pages/booking/partials/actions/EditGuestDetails.vue';
import MoveBooking from '@/pages/booking/partials/actions/MoveBooking.vue';
import AddInternalNotes from '@/pages/booking/partials/actions/AddInternalNotes.vue';
import UndoCheckIn from '@/pages/booking/partials/actions/UndoCheckIn.vue';
import CancelBooking from '@/pages/booking/partials/actions/CancelBooking.vue';

import { ref, onUnmounted } from 'vue';
import Icon from '@/theme/components/wrappers/Icon.vue';

const toastMessage = ref('');
const showToast = ref(false);

let toastTimer: ReturnType<typeof setTimeout> | undefined;

function displayToast(message: string) {
    toastMessage.value = message;
    showToast.value = true;

    if (toastTimer) {
        clearTimeout(toastTimer);
    }

    toastTimer = setTimeout(() => {
        showToast.value = false;
    }, 3000);
}

onUnmounted(() => {
    if (toastTimer) {
        clearTimeout(toastTimer);
    }
});

function resendConfirmation() {
    displayToast('Confirmation email resent successfully.');
}

function resendOperatorEmail() {
    displayToast('Operator booking email resent successfully.');
}

defineProps<{
    booking: {
        reference: string;
        guest: {
            firstName: string;
            lastName: string;
            email: string;
            phone: string;
        };
        experience: {
            name: string;
            operator: string;
            departure: string;
            departureDate: string;
            departureTime: string;
            endTime: string;
            adultPrice: number;
            childPrice: number;
            ticketCount: number;
        };
        payment: {
            total: number;
            deposit: number;
            balance: number;
            status: string;
        };
        boarding: {
            status: string;
            checkedInAt: string | null;
            ticketStatus: string;
        };
        passengers: {
            adults: number;
            children: number;
        };
    };
}>();
</script>

<template>
    <section aria-labelledby="booking-actions-heading">
        <h2 id="booking-actions-heading" class="h5 mb-3">Booking actions</h2>

        <BookingActionAccordion
            title="Edit guest contact details"
            subtitle="Update name, email, and phone"
            icon="pencil"
            icon-class="bg-primary-subtle text-primary"
        >
            <EditGuestDetails :booking="booking" />
        </BookingActionAccordion>

        <BookingActionAccordion
            title="Move booking to another departure"
            subtitle="Same ticket prices, another departure"
            icon="calendar-days"
            icon-class="bg-info-subtle text-info"
        >
            <MoveBooking :booking="booking" />
        </BookingActionAccordion>

        <BookingActionAccordion
            title="Resend first / second confirmation"
            subtitle="Send the confirmation email again"
            icon="mail"
            icon-class="bg-success-subtle text-success"
            :expandable="false"
            :on-header-click="resendConfirmation"
        />

        <BookingActionAccordion
            title="Resend booking email to operator"
            subtitle="Notify the operator again"
            icon="send"
            icon-class="bg-purple-subtle text-purple"
            :expandable="false"
            :on-header-click="resendOperatorEmail"
        />

        <BookingActionAccordion
            title="Add internal notes"
            subtitle="Visible to staff only"
            icon="sticky-note"
            icon-class="bg-warning-subtle text-warning"
        >
            <AddInternalNotes :booking="booking" />
        </BookingActionAccordion>

        <BookingActionAccordion
            title="Cancel check-in"
            subtitle="Clear boarding without changing payment"
            icon="undo-2"
            icon-class="bg-secondary-subtle text-secondary"
        >
            <UndoCheckIn :booking="booking" />
        </BookingActionAccordion>

        <BookingActionAccordion
            title="Cancel booking and process refund"
            subtitle="Cancel tickets and preview the refund"
            icon="circle-x"
            icon-class="bg-danger-subtle text-danger"
        >
            <CancelBooking :booking="booking" />
        </BookingActionAccordion>

        <Teleport to="body">
            <div
                v-if="showToast"
                class="booking-toast alert alert-success alert-bordered border-start border-success d-flex align-items-center gap-2 mb-0"
                role="status"
                aria-live="polite"
            >
                <Icon icon="circle-check" set="lucide" class="fs-xl" />
                <span>{{ toastMessage }}</span>
            </div>
        </Teleport>
    </section>
</template>

<style lang="scss">
.booking-toast {
    position: fixed;
    bottom: 24px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 99999;
    min-width: 280px;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
}
</style>
