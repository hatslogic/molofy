<script setup lang="ts">
import { computed } from 'vue';

import { useBookingFormat } from '@/composables/bookings/useBookingFormat';
import { useBookingView } from '@/composables/bookings/useBookingView';
import { useTranslations } from '@/composables/useTranslations';

import BookingActions from './partials/BookingActions.vue';
import BookingDetails from './partials/BookingDetails.vue';
import BookingHistory from './partials/BookingHistory.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';

import BookingController from '@/actions/App/Modules/Booking/Http/Controllers/BookingController';

import type { BookingShowPageProps } from '@/types/booking';

const props = defineProps<BookingShowPageProps>();

const { t } = useTranslations();
const { formatMoney } = useBookingFormat();
const { toBookingView } = useBookingView();

const booking = computed(() => {
    const view = toBookingView(props.booking);

    return {
        ...view,
        payment: {
            ...view.payment,
            totalLabel: formatMoney(view.payment.total, view.currency),
            depositLabel: formatMoney(view.payment.deposit, view.currency),
            balanceLabel: formatMoney(view.payment.balance, view.currency),
        },
    };
});
</script>

<template>
    <div>
        <PageBreadcrumb
            :title="t('Booking details')"
            :subtitle="
                t(
                    'Check booking information and perform administrator actions.',
                )
            "
            :parent="t('Bookings')"
            :parent-url="BookingController.index.url()"
        />

        <div class="d-flex flex-column gap-4">
            <BookingDetails :booking="booking" />
            <BookingActions :booking="booking" />
            <BookingHistory :booking="booking" />
        </div>
    </div>
</template>
