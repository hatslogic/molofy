<script setup lang="ts">
import BookingInfoCard from '@/theme/components/booking/BookingInfoCard.vue';
import BookingInfoRow from '@/theme/components/booking/BookingInfoRow.vue';
// Temporary booking data for UI development.
// Later, this will come from Laravel through Inertia props.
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
    <section aria-label="Booking information">
        <div class="row g-3">
            <!-- Guest details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    title="Guest details"
                    :subtitle="`${booking.guest.firstName} ${booking.guest.lastName}`"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            label="First name"
                            :value="booking.guest.firstName"
                        />

                        <BookingInfoRow
                            label="Last name"
                            :value="booking.guest.lastName"
                        />

                        <BookingInfoRow
                            label="Email address"
                            :value="booking.guest.email"
                        />

                        <BookingInfoRow
                            label="Mobile number"
                            :value="booking.guest.phone"
                        />
                    </dl>
                </BookingInfoCard>
            </div>

            <!-- Experience details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    title="Experience details"
                    :subtitle="booking.experience.name"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            label="Experience"
                            :value="booking.experience.name"
                        />

                        <BookingInfoRow
                            label="Operator"
                            :value="booking.experience.operator"
                        />

                        <BookingInfoRow
                            label="Departure"
                            :value="booking.experience.departure"
                        />

                        <BookingInfoRow
                            label="Total tickets"
                            :value="booking.experience.ticketCount"
                        />
                    </dl>
                </BookingInfoCard>
            </div>

            <!-- Payment details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    title="Payment details"
                    :subtitle="booking.payment.status"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            label="Total amount"
                            :value="booking.payment.total"
                        />

                        <BookingInfoRow
                            label="Deposit paid"
                            :value="booking.payment.deposit"
                        />

                        <BookingInfoRow
                            label="Balance payable"
                            :value="booking.payment.balance"
                        />

                        <BookingInfoRow
                            label="Payment status"
                            :value="booking.payment.status"
                        />
                    </dl>
                </BookingInfoCard>
            </div>

            <!-- Boarding details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    title="Boarding details"
                    :subtitle="booking.boarding.status"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            label="Boarding status"
                            :value="booking.boarding.status"
                        />

                        <BookingInfoRow
                            label="Checked in at"
                            :value="booking.boarding.checkedInAt"
                        />

                        <BookingInfoRow
                            label="Ticket status"
                            :value="booking.boarding.ticketStatus"
                        />
                    </dl>
                </BookingInfoCard>
            </div>
        </div>
    </section>
</template>
