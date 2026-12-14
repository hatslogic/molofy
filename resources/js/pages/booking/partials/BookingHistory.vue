<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    booking: {
        reference: string;
        guest: {
            firstName: string;
            lastName: string;
            email: string;
        };
        experience: {
            name: string;
            operator: string;
        };
        payment: {
            deposit: number;
        };
        passengers: {
            adults: number;
            children: number;
        };
    };
}>();

// Temporary activity data.
// Later, this will come from Laravel.
const guestName = computed(
    () => `${props.booking.guest.firstName} ${props.booking.guest.lastName}`,
);

const activities = computed(() => [
    {
        id: 1,
        startTime: '08:45, 12 Dec',
        endTime: '09:00, 12 Dec',
        title: 'Guest checked in',
        description: 'QR ticket scanned at boarding.',
        name: guestName.value,
        className: 'bg-primary',
    },
    {
        id: 2,
        startTime: '07:03, 12 Dec',
        endTime: '07:05, 12 Dec',
        title: 'Operator notified',
        description: `${props.booking.experience.operator} has received the booking notification.`,
        name: props.booking.experience.operator,
        className: 'bg-danger',
    },
    {
        id: 3,
        startTime: '07:02, 12 Dec',
        endTime: '07:03, 12 Dec',
        title: 'Confirmation email sent',
        description: `Guest confirmation sent to ${props.booking.guest.email}.`,
        name: guestName.value,
        className: 'bg-warning',
    },
    {
        id: 4,
        startTime: '07:01, 12 Dec',
        endTime: '07:02, 12 Dec',
        title: 'Down payment',
        description: `€${props.booking.payment.deposit} recorded via Stripe.`,
        name: guestName.value,
        className: 'bg-info',
    },
    {
        id: 5,
        startTime: '07:00, 12 Dec',
        endTime: '07:01, 12 Dec',
        title: 'Booking created',
        description: `${guestName.value} has reserved ${props.booking.passengers.adults + props.booking.passengers.children} places for ${props.booking.experience.name}.`,
        name: guestName.value,
        className: 'bg-secondary',
    },
]);

const internalNote = 'The guest requested boarding in the morning if possible.';
</script>

<template>
    <section class="card mb-3" aria-labelledby="booking-history-heading">
        <div class="card-header">
            <h5 id="booking-history-heading" class="card-title mb-0">
                Booking process
            </h5>
        </div>

        <div class="card-body">
            <p class="text-muted">
                Chronological sequence of booking, payment, email, boarding and
                administrator actions.
            </p>

            <div class="timeline">
                <div
                    v-for="(activity, index) in activities"
                    :key="activity.id"
                    class="timeline-item d-flex align-items-stretch"
                >
                    <div class="timeline-time pe-3 text-muted">
                        <div>{{ activity.startTime }}</div>
                        <div class="text-muted">to {{ activity.endTime }}</div>
                    </div>

                    <div class="timeline-dot" :class="activity.className"></div>

                    <div
                        class="timeline-content ps-3"
                        :class="{ 'pb-4': index < activities.length - 1 }"
                    >
                        <h5 class="mb-1">{{ activity.title }}</h5>
                        <p class="mb-1 text-muted">
                            {{ activity.description }}
                        </p>
                        <span class="text-primary fw-semibold">
                            By {{ activity.name }}
                        </span>
                    </div>
                </div>
            </div>

            <div
                class="alert alert-info d-flex align-items-center gap-2 mb-0"
                role="note"
            >
                <i class="ri ri-information-line fs-xl" aria-hidden="true"></i>

                <div>
                    <strong class="d-block">Internal note</strong>
                    {{ internalNote }}
                </div>
            </div>
        </div>
    </section>
</template>
