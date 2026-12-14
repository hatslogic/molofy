<script setup lang="ts">
import BookingDetails from './partials/BookingDetails.vue';
import BookingActions from './partials/BookingActions.vue';
import BookingHistory from './partials/BookingHistory.vue';

const booking = {
    reference: 'MLF-2026-00001',

    guest: {
        firstName: 'Anna',
        lastName: 'Müller',
        email: 'anna.mueller@example.com',
        phone: '+49 151 23456789',
    },

    experience: {
        name: 'Discover the Caribbean of Europe',
        operator: 'Maddalena Sea Tours',

        // Existing display value
        departure: '12 December 2026, 09:00',

        // Additional structured values
        departureDate: '2026-12-12',
        departureTime: '09:00',
        endTime: '16:30',

        adultPrice: 150,
        childPrice: 130,

        ticketCount: 4,
    },

    payment: {
        total: 580,
        deposit: 58,
        balance: 522,
        status: 'Paid',
    },

    boarding: {
        status: 'Checked in',
        checkedInAt: '12 December 2026, 08:45',
        ticketStatus: 'Scanned',
    },

    passengers: {
        adults: 3,
        children: 1,
    },
};
</script>

<template>
    <div class="container-fluid py-3">
        <h1 class="h4 mb-4">Booking details</h1>

        <div class="d-flex flex-column gap-4">
            <BookingDetails :booking="booking" />

            <BookingActions :booking="booking" />

            <BookingHistory :booking="booking" />
        </div>
    </div>
</template>
