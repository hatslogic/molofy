<script setup lang="ts">
import { useTranslations } from '@/composables/useTranslations';
import BookingInfoCard from '@/theme/components/booking/BookingInfoCard.vue';
import BookingInfoRow from '@/theme/components/booking/BookingInfoRow.vue';
import type { BookingView } from '@/types/booking';

defineProps<{
    booking: BookingView & {
        payment: BookingView['payment'] & {
            totalLabel: string;
            depositLabel: string;
            balanceLabel: string;
        };
    };
}>();

const { t } = useTranslations();
</script>

<template>
    <section :aria-label="t('Booking Information')">
        <div class="row g-3">
            <!-- Guest details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    :title="t('Guest Details')"
                    :subtitle="`${booking.guest.firstName} ${booking.guest.lastName}`"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            :label="t('First Name')"
                            :value="booking.guest.firstName"
                        />

                        <BookingInfoRow
                            :label="t('Last Name')"
                            :value="booking.guest.lastName"
                        />

                        <BookingInfoRow
                            :label="t('Email Address')"
                            :value="booking.guest.email"
                        />

                        <BookingInfoRow
                            :label="t('Mobile Number')"
                            :value="booking.guest.phone"
                        />
                    </dl>
                </BookingInfoCard>
            </div>

            <!-- Experience details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    :title="t('Experience Details')"
                    :subtitle="booking.experience.name"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            :label="t('Experience')"
                            :value="booking.experience.name"
                        />

                        <BookingInfoRow
                            :label="t('Operator')"
                            :value="booking.experience.operator"
                        />

                        <BookingInfoRow
                            :label="t('Departure')"
                            :value="booking.experience.departure"
                        />

                        <BookingInfoRow
                            :label="t('Total Tickets')"
                            :value="booking.experience.ticketCount"
                        />
                    </dl>
                </BookingInfoCard>
            </div>

            <!-- Payment details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    :title="t('Payment Details')"
                    :subtitle="booking.payment.status"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            :label="t('Total Amount')"
                            :value="booking.payment.totalLabel"
                        />

                        <BookingInfoRow
                            :label="t('Deposit Paid')"
                            :value="booking.payment.depositLabel"
                        />

                        <BookingInfoRow
                            :label="t('Balance Payable')"
                            :value="booking.payment.balanceLabel"
                        />

                        <BookingInfoRow
                            :label="t('Payment Status')"
                            :value="booking.payment.status"
                        />
                    </dl>
                </BookingInfoCard>
            </div>

            <!-- Boarding details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    :title="t('Boarding Details')"
                    :subtitle="booking.boarding.status"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            :label="t('Boarding Status')"
                            :value="booking.boarding.status"
                        />

                        <BookingInfoRow
                            :label="t('Checked In At')"
                            :value="booking.boarding.checkedInAt"
                        />

                        <BookingInfoRow
                            :label="t('Ticket Status')"
                            :value="booking.boarding.ticketStatus"
                        />
                    </dl>
                </BookingInfoCard>
            </div>
        </div>
    </section>
</template>
