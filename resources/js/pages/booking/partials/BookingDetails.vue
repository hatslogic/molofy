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
    <section :aria-label="t('Booking information')">
        <div class="row g-3">
            <!-- Guest details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    :title="t('Guest details')"
                    :subtitle="`${booking.guest.firstName} ${booking.guest.lastName}`"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            :label="t('First name')"
                            :value="booking.guest.firstName"
                        />

                        <BookingInfoRow
                            :label="t('Last name')"
                            :value="booking.guest.lastName"
                        />

                        <BookingInfoRow
                            :label="t('Email address')"
                            :value="booking.guest.email"
                        />

                        <BookingInfoRow
                            :label="t('Mobile number')"
                            :value="booking.guest.phone"
                        />
                    </dl>
                </BookingInfoCard>
            </div>

            <!-- Experience details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    :title="t('Experience details')"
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
                            :label="t('Total tickets')"
                            :value="booking.experience.ticketCount"
                        />
                    </dl>
                </BookingInfoCard>
            </div>

            <!-- Payment details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    :title="t('Payment details')"
                    :subtitle="booking.payment.status"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            :label="t('Total amount')"
                            :value="booking.payment.totalLabel"
                        />

                        <BookingInfoRow
                            :label="t('Deposit paid')"
                            :value="booking.payment.depositLabel"
                        />

                        <BookingInfoRow
                            :label="t('Balance payable')"
                            :value="booking.payment.balanceLabel"
                        />

                        <BookingInfoRow
                            :label="t('Payment status')"
                            :value="booking.payment.status"
                        />
                    </dl>
                </BookingInfoCard>
            </div>

            <!-- Boarding details -->
            <div class="col-12 col-md-6">
                <BookingInfoCard
                    :title="t('Boarding details')"
                    :subtitle="booking.boarding.status"
                >
                    <dl class="mb-0">
                        <BookingInfoRow
                            :label="t('Boarding status')"
                            :value="booking.boarding.status"
                        />

                        <BookingInfoRow
                            :label="t('Checked in at')"
                            :value="booking.boarding.checkedInAt"
                        />

                        <BookingInfoRow
                            :label="t('Ticket status')"
                            :value="booking.boarding.ticketStatus"
                        />
                    </dl>
                </BookingInfoCard>
            </div>
        </div>
    </section>
</template>
