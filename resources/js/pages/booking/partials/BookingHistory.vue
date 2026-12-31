<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, watch } from 'vue';

import { useBookingFormat } from '@/composables/bookings/useBookingFormat';
import { useTranslations } from '@/composables/useTranslations';

import type { BookingTimelineEvent, BookingView } from '@/types/booking';

const REFRESH_DELAY_MS = 10000;

const props = defineProps<{
    booking: BookingView;
}>();

const page = usePage();
const { t } = useTranslations();
const { formatMoney, formatDateTime, formatDeparture } = useBookingFormat();

const guestName = computed(() =>
    `${props.booking.guest.firstName} ${props.booking.guest.lastName}`.trim(),
);

let timeoutId: ReturnType<typeof setTimeout> | null = null;

/**
 * Fetch booking history after the queued email has had time to send.
 */
const reloadHistory = (): void => {
    if (timeoutId !== null) {
        clearTimeout(timeoutId);
    }

    timeoutId = setTimeout(() => {
        timeoutId = null;
        router.reload({ only: ['booking'] });
    }, REFRESH_DELAY_MS);
};

watch(
    () => Boolean(page.flash.refresh_history),
    (refresh) => {
        if (refresh) {
            reloadHistory();
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    if (timeoutId !== null) {
        clearTimeout(timeoutId);
    }
});

/**
 * Read an event value as text.
 */
const text = (event: BookingTimelineEvent, key: string): string =>
    String(event.data[key] ?? '');

/**
 * Read a Y-m-d H:i event value as a readable departure.
 */
const departure = (event: BookingTimelineEvent, key: string): string => {
    const [date, time] = text(event, key).split(' ');

    return formatDeparture(date, time, true);
};

/**
 * Translate a cancellation source code.
 */
const sourceLabel = (source: string): string =>
    ({
        guest: t('Guest Request'),
        provider: t('Operator / Provider'),
        weather: t('Weather'),
        no_show: t('No-show'),
        other: t('Other'),
    })[source] ?? source;

/**
 * Describe a timeline event for the booking process list.
 */
const describe = (
    event: BookingTimelineEvent,
): { title: string; description: string; name: string; className: string } => {
    const currency = text(event, 'currency') || props.booking.currency;
    const amount = formatMoney(Number(event.data.amount ?? 0), currency);

    switch (event.type) {
        case 'booking_created':
            return {
                title: t('Booking Created'),
                description: t(
                    ':name has reserved :count places for :experience.',
                    {
                        name: text(event, 'guest_name'),
                        count: text(event, 'guests'),
                        experience: text(event, 'experience'),
                    },
                ),
                name: guestName.value,
                className: 'bg-secondary',
            };
        case 'payment':
            return {
                title:
                    text(event, 'payment_type') === 'deposit'
                        ? t('Down Payment')
                        : t('Balance Payment'),
                description: t(':amount recorded via :provider (:reference).', {
                    amount,
                    provider: text(event, 'provider'),
                    reference: text(event, 'reference') || '—',
                }),
                name: guestName.value,
                className: 'bg-info',
            };
        case 'payment_failed':
            return {
                title: t('Payment Failed'),
                description: text(event, 'reason') || amount,
                name: guestName.value,
                className: 'bg-danger',
            };
        case 'refund':
            return {
                title: t('Refund'),
                description: t(':amount refund is :status.', {
                    amount,
                    status:
                        text(event, 'status') === 'succeeded'
                            ? t('Paid Out')
                            : text(event, 'status') === 'pending'
                              ? t('pending')
                              : text(event, 'status'),
                }),
                name: guestName.value,
                className: 'bg-warning',
            };
        case 'email': {
            const titles: Record<string, string> = {
                boat_booking_confirmation: t('Confirmation Email Sent'),
                boat_booking_second_confirmation: t('Meeting Point Email Sent'),
                boat_booking_cancellation: t('Cancellation Email Sent'),
                boat_operator_booking: t('Operator Notified'),
            };

            return {
                title: titles[text(event, 'template_code')] ?? t('Email Sent'),
                description: t('Email sent to :email.', {
                    email: text(event, 'recipient_email'),
                }),
                name:
                    text(event, 'recipient_type') === 'provider'
                        ? props.booking.experience.operator
                        : guestName.value,
                className:
                    text(event, 'template_code') === 'boat_operator_booking'
                        ? 'bg-danger'
                        : 'bg-warning',
            };
        }
        case 'check_in':
            return {
                title: t('Guest Checked In'),
                description:
                    text(event, 'method') === 'qr'
                        ? t('QR ticket scanned at boarding.')
                        : t('Checked in manually.'),
                name: text(event, 'by') || guestName.value,
                className: 'bg-primary',
            };
        case 'check_in_cancelled':
            return {
                title: t('Check-In Cancelled'),
                description: t(':reason (by :by)', {
                    reason: text(event, 'reason'),
                    by: text(event, 'by') || '—',
                }),
                name: text(event, 'by') || guestName.value,
                className: 'bg-secondary',
            };
        case 'move':
            return {
                title: t('Booking Moved'),
                description: t(
                    'Moved from :from to :to by :by. Reason: :reason',
                    {
                        from: departure(event, 'from'),
                        to: departure(event, 'to'),
                        by: text(event, 'by'),
                        reason: text(event, 'reason'),
                    },
                ),
                name: text(event, 'by'),
                className: 'bg-info',
            };
        case 'cancellation':
            return {
                title: t('Booking Cancelled'),
                description: t(
                    'Cancelled by :by (:source). :reason Refundable: :amount.',
                    {
                        by: text(event, 'by'),
                        source: sourceLabel(text(event, 'source')),
                        reason: text(event, 'reason'),
                        amount: formatMoney(
                            Number(event.data.refundable_amount ?? 0),
                            currency,
                        ),
                    },
                ),
                name: text(event, 'by'),
                className: 'bg-danger',
            };
    }
};

const activities = computed(() =>
    props.booking.timeline.map((event, index) => ({
        id: index,
        occurredAt: formatDateTime(event.occurred_at),
        ...describe(event),
    })),
);
</script>

<template>
    <section class="card mb-3" aria-labelledby="booking-history-heading">
        <div class="card-header">
            <h5 id="booking-history-heading" class="card-title mb-0">
                {{ t('Booking Process') }}
            </h5>
        </div>

        <div class="card-body">
            <p class="text-muted">
                {{
                    t(
                        'Chronological sequence of booking, payment, email, boarding and administrator actions.',
                    )
                }}
            </p>

            <div class="timeline">
                <div
                    v-for="(activity, index) in activities"
                    :key="activity.id"
                    class="timeline-item d-flex align-items-stretch"
                >
                    <div class="timeline-time pe-3 text-muted">
                        {{ activity.occurredAt }}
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
                            {{ t('By :name', { name: activity.name }) }}
                        </span>
                    </div>
                </div>
            </div>

            <div
                v-for="note in booking.notes"
                :key="note.id"
                class="alert alert-info d-flex align-items-center gap-2 mb-0 mt-3"
                role="note"
            >
                <i class="ri ri-information-line fs-xl" aria-hidden="true"></i>

                <div>
                    <strong class="d-block">{{ t('Internal Note') }}</strong>
                    {{ note.note }}
                </div>
            </div>
        </div>
    </section>
</template>
