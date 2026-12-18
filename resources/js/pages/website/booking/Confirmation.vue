<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { home } from '@/routes';
import { index as boatsIndex } from '@/routes/boats';
import type { WebsiteBookingPageProps } from '@/types';
import BookingFlowHero from '@/website/components/BookingFlowHero.vue';
import { boardingQrPng, boardingQrSvg } from '@/website/utils/boardingQr';
import {
    formatBookingDate,
    formatBookingDateShort,
    formatMoney,
    guestText,
} from '@/website/utils/bookingPrice';

const { t } = useTranslations();

const props = withDefaults(defineProps<WebsiteBookingPageProps>(), {
    boat: null,
    experience: null,
    experiences: () => [],
    availability: () => ({}),
    date: null,
    adults: null,
    children: null,
    reference: null,
    booking: null,
});

const booking = computed(() => props.booking ?? null);

const boat = computed(
    () => booking.value?.experience ?? props.experience ?? undefined,
);

const visitor = computed(() => booking.value?.visitor ?? null);

const draft = computed(() => ({
    date: booking.value?.date ?? props.date ?? null,
    adults: booking.value?.adults ?? props.adults ?? 1,
    children: booking.value?.children ?? props.children ?? 0,
}));

const price = computed(() => {
    if (!booking.value) {
        return null;
    }

    return {
        guests: booking.value.adults + booking.value.children,
        lines: booking.value.lines,
        total: booking.value.total,
        deposit: booking.value.deposit,
        onBoard: booking.value.balance,
    };
});

const bookingReference = computed(
    () => booking.value?.reference ?? props.reference ?? '',
);

const boardingTime = computed(
    () => boat.value?.time.split(/[–-]/)[0]?.trim() ?? '',
);

const leadGuest = computed(() =>
    visitor.value ? `${visitor.value.firstName} ${visitor.value.lastName}` : '',
);

const qrPayload = computed(() => {
    if (!boat.value || !price.value || !visitor.value) {
        return bookingReference.value;
    }

    return [
        'MOLOFY BOARDING PASS',
        `Booking reference: ${bookingReference.value}`,
        `Boat: ${boat.value.name}`,
        `Date and time: ${formatBookingDate(draft.value.date)}, ${boardingTime.value}`,
        `Guests: ${guestText(draft.value, boat.value)}`,
        `Lead guest: ${leadGuest.value}`,
    ].join('\n');
});

const qrTitle = computed(() =>
    t('Boarding pass QR code for booking {reference}', {
        reference: bookingReference.value,
    }),
);

const qrSvg = computed(() => boardingQrSvg(qrPayload.value, qrTitle.value));

const copied = ref(false);

const copyReference = async (): Promise<void> => {
    try {
        await navigator.clipboard.writeText(bookingReference.value);
        copied.value = true;
        window.setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch {
        copied.value = false;
    }
};

const downloadQr = (): void => {
    const href = boardingQrPng(qrPayload.value);
    if (!href) {
        return;
    }

    const link = document.createElement('a');
    link.href = href;
    link.download = `molofy-boarding-${bookingReference.value}.png`;
    link.click();
};

const printSummary = (): void => {
    window.print();
};
</script>

<template>
    <div class="flow-page">
        <Head
            :title="
                bookingReference
                    ? t('Booking {reference}', { reference: bookingReference })
                    : t('Booking Confirmation')
            "
        />

        <BookingFlowHero
            :title="t('Booking Confirmed')"
            :back-href="home.url()"
            :back-label="t('Back to Home')"
            :current-step="4"
            :boat-slug="boat?.slug"
        />

        <div class="container">
            <div v-if="!booking" class="state-card flow-card">
                <i class="icon-ship" aria-hidden="true"></i>
                <h2>Booking not found</h2>
                <p>
                    We could not find this booking confirmation. Start a new
                    booking from our boats.
                </p>
                <Link :href="boatsIndex()" class="btn-gold">
                    Discover our boats
                    <i class="icon-arrow-right" aria-hidden="true"></i>
                </Link>
            </div>

            <div
                v-else-if="!boat || !price || !visitor"
                class="state-card flow-card"
            >
                <i class="icon-ship" aria-hidden="true"></i>
                <h2>Booking confirmed</h2>
                <p>
                    Your booking
                    <strong v-if="bookingReference">{{
                        bookingReference
                    }}</strong>
                    was saved, but some details could not be loaded. Please keep
                    your booking reference.
                </p>
                <Link :href="home()" class="btn-gold">
                    Back to home
                    <i class="icon-arrow-right" aria-hidden="true"></i>
                </Link>
            </div>

            <template v-else>
                <section class="confirm-hero flow-card">
                    <div class="confirm-icon" aria-hidden="true">
                        <svg viewBox="0 0 52 52">
                            <circle cx="26" cy="26" r="24" />
                            <path d="M15 27l7 7 15-16" />
                        </svg>
                    </div>
                    <span class="step-label">{{ t('Booking Confirmed') }}</span>
                    <h2 class="confirm-title">
                        {{
                            t(
                                'Thank you, {name}! Your day on the water is booked.',
                                { name: visitor.firstName },
                            )
                        }}
                    </h2>
                    <p class="confirm-text">
                        {{ t('We have received your booking for') }}
                        <strong>{{ boat.name }}</strong>
                        {{ t('on') }}
                        <strong>{{ formatBookingDate(draft.date) }}</strong>.
                        {{ t('A confirmation would be sent to') }}
                        <strong>{{ visitor.email }}</strong>.
                    </p>
                    <div class="ref-box">
                        <span>{{ t('Booking Reference') }}</span>
                        <strong id="refCode">{{ bookingReference }}</strong>
                        <button
                            id="copyRef"
                            type="button"
                            class="btn-light btn-sm"
                            @click="copyReference"
                        >
                            <i class="icon-copy" aria-hidden="true"></i>
                            {{ copied ? t('Copied') : t('Copy') }}
                        </button>
                    </div>
                </section>

                <section
                    class="boarding-pass flow-card"
                    aria-labelledby="passTitle"
                >
                    <div class="boarding-pass__qr" v-html="qrSvg"></div>
                    <div class="boarding-pass__body">
                        <span class="step-label">
                            <i class="icon-scan" aria-hidden="true"></i>
                            {{ t('Boarding Pass') }}
                        </span>
                        <h3 id="passTitle">
                            {{ t('Show this QR code when you board') }}
                        </h3>
                        <p class="muted">
                            {{
                                t(
                                    'The crew scans it at the meeting point to check in your group. Save it on your phone or print this page.',
                                )
                            }}
                        </p>
                        <dl class="pass-list">
                            <div>
                                <dt>{{ t('Reference') }}</dt>
                                <dd>{{ bookingReference }}</dd>
                            </div>
                            <div>
                                <dt>{{ t('Date') }}</dt>
                                <dd>
                                    {{ formatBookingDateShort(draft.date) }}
                                </dd>
                            </div>
                            <div>
                                <dt>{{ t('Boarding') }}</dt>
                                <dd>{{ boardingTime }}</dd>
                            </div>
                            <div>
                                <dt>{{ t('Guests') }}</dt>
                                <dd>{{ price.guests }}</dd>
                            </div>
                            <div>
                                <dt>{{ t('Lead Guest') }}</dt>
                                <dd>{{ leadGuest }}</dd>
                            </div>
                        </dl>
                        <button
                            type="button"
                            class="btn-gold btn-sm"
                            @click="downloadQr"
                        >
                            <i class="icon-download" aria-hidden="true"></i>
                            {{ t('Download QR Code') }}
                        </button>
                    </div>
                </section>

                <div class="confirm-grid">
                    <section class="flow-card review-card">
                        <header class="review-head">
                            <h3>
                                <i class="icon-ship" aria-hidden="true"></i>
                                {{ t('Selected Boat') }}
                            </h3>
                        </header>
                        <div class="review-boat">
                            <img
                                v-if="boat.gallery[0]"
                                :src="boat.gallery[0]"
                                :alt="boat.name"
                            />
                            <div>
                                <span class="badge-navy">{{
                                    boat.typeLabel
                                }}</span>
                                <h3>{{ boat.name }}</h3>
                                <p>{{ boat.headline }}</p>
                                <ul class="review-boat__meta">
                                    <li>
                                        <i
                                            class="icon-map-pin"
                                            aria-hidden="true"
                                        ></i>
                                        {{ boat.departure }}
                                    </li>
                                    <li>
                                        <i
                                            class="icon-ship"
                                            aria-hidden="true"
                                        ></i>
                                        {{
                                            t(
                                                '{vessel} · up to {count} guests',
                                                {
                                                    vessel: boat.vessel,
                                                    count: boat.capacity,
                                                },
                                            )
                                        }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <section class="flow-card review-card">
                        <header class="review-head">
                            <h3>
                                <i class="icon-calendar" aria-hidden="true"></i>
                                {{ t('Booking Details') }}
                            </h3>
                        </header>
                        <dl class="info-list">
                            <div class="info-row">
                                <dt>{{ t('Date') }}</dt>
                                <dd>
                                    <strong>{{
                                        formatBookingDate(draft.date)
                                    }}</strong>
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>{{ t('Time') }}</dt>
                                <dd>
                                    {{ boat.time }}
                                    <span class="muted"
                                        >({{ boat.duration }})</span
                                    >
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>{{ t('Guests') }}</dt>
                                <dd>
                                    {{ guestText(draft, boat) }}
                                    <span class="muted"
                                        >·
                                        {{
                                            t('{count} in total', {
                                                count: price.guests,
                                            })
                                        }}</span
                                    >
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>{{ t('Departure') }}</dt>
                                <dd>{{ boat.departure }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="flow-card review-card">
                        <header class="review-head">
                            <h3>
                                <i class="icon-user" aria-hidden="true"></i>
                                {{ t('Contact Details') }}
                            </h3>
                        </header>
                        <dl class="info-list">
                            <div class="info-row">
                                <dt>{{ t('Name') }}</dt>
                                <dd>{{ leadGuest }}</dd>
                            </div>
                            <div class="info-row">
                                <dt>{{ t('Email') }}</dt>
                                <dd>{{ visitor.email }}</dd>
                            </div>
                            <div class="info-row">
                                <dt>{{ t('Phone') }}</dt>
                                <dd>{{ visitor.phone }}</dd>
                            </div>
                            <div class="info-row">
                                <dt>{{ t('Address') }}</dt>
                                <dd>
                                    {{ visitor.street }},
                                    {{ visitor.postalCity }},
                                    {{ visitor.country }}
                                </dd>
                            </div>
                            <div v-if="visitor.requests" class="info-row">
                                <dt>{{ t('Special Requests') }}</dt>
                                <dd>{{ visitor.requests }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="flow-card review-card">
                        <header class="review-head">
                            <h3>
                                <i class="icon-wallet" aria-hidden="true"></i>
                                {{ t('Price Overview') }}
                            </h3>
                        </header>
                        <dl class="sum-lines">
                            <div
                                v-for="line in price.lines"
                                :key="line.label"
                                class="sum-row"
                            >
                                <dt>
                                    {{ line.label }}
                                    <small>{{ line.detail }}</small>
                                </dt>
                                <dd>{{ formatMoney(line.amount) }}</dd>
                            </div>
                        </dl>
                        <dl class="sum-totals">
                            <div class="sum-row sum-row--total">
                                <dt>{{ t('Booking Total') }}</dt>
                                <dd>{{ formatMoney(price.total) }}</dd>
                            </div>
                            <div class="sum-row">
                                <dt>{{ t('Deposit (Paid Online)') }}</dt>
                                <dd>{{ formatMoney(price.deposit) }}</dd>
                            </div>
                            <div class="sum-row sum-row--due">
                                <dt>{{ t('Pay on Site (Cash or Card)') }}</dt>
                                <dd>{{ formatMoney(price.onBoard) }}</dd>
                            </div>
                        </dl>
                    </section>
                </div>

                <section class="flow-card next-steps">
                    <h3>{{ t('What Happens Next?') }}</h3>
                    <ol>
                        <li>
                            <span>
                                <i class="icon-mail" aria-hidden="true"></i>
                            </span>
                            <div>
                                <strong>{{ t('Check Your Inbox') }}</strong>
                                <p>
                                    {{
                                        t(
                                            'Your booking confirmation and meeting-point details would arrive by email.',
                                        )
                                    }}
                                </p>
                            </div>
                        </li>
                        <li>
                            <span>
                                <i class="icon-map-pin" aria-hidden="true"></i>
                            </span>
                            <div>
                                <strong>{{
                                    t('Arrive 20 Minutes Early')
                                }}</strong>
                                <p>
                                    {{
                                        t(
                                            'The exact meeting point in {location} is shared 24 hours before departure. Be there before {time} and show your QR code to board.',
                                            {
                                                location: boat.location,
                                                time: boardingTime,
                                            },
                                        )
                                    }}
                                </p>
                            </div>
                        </li>
                        <li>
                            <span>
                                <i class="icon-wallet" aria-hidden="true"></i>
                            </span>
                            <div>
                                <strong>{{ t('Pay the Rest on Site') }}</strong>
                                <p>
                                    {{
                                        t(
                                            '{amount} in cash or by card. Bring swimwear, a towel and sun protection.',
                                            {
                                                amount: formatMoney(
                                                    price.onBoard,
                                                ),
                                            },
                                        )
                                    }}
                                </p>
                            </div>
                        </li>
                    </ol>
                </section>

                <div class="confirm-actions">
                    <Link :href="home()" class="btn-gold btn-lg">
                        <i class="icon-arrow-left" aria-hidden="true"></i>
                        {{ t('Back to Home') }}
                    </Link>
                    <button
                        type="button"
                        class="btn-outline btn-lg"
                        @click="printSummary"
                    >
                        <i class="icon-printer" aria-hidden="true"></i>
                        {{ t('Print Overview') }}
                    </button>
                    <Link :href="boatsIndex()" class="btn-ghost btn-lg">
                        {{ t('Book Another Experience') }}
                    </Link>
                </div>
            </template>
        </div>
    </div>
</template>

<style lang="scss">
@use '../../../website/scss/variables' as *;

.badge-navy {
    display: inline-block;
    padding: 5px 12px;
    border-radius: $radius-sm;
    background: $navy;
    color: $gold-300;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
}

.confirm-hero {
    position: relative;
    overflow: hidden;
    margin-bottom: 24px;
    padding: 52px 40px 40px;
    text-align: center;

    &::before {
        content: '';
        position: absolute;
        inset: 0 0 auto;
        height: 6px;
        background: linear-gradient(90deg, $gold, $gold-300, $gold);
    }

    @media (max-width: $tablet-md) {
        padding: 40px 22px 28px;
    }
}

.confirm-icon {
    width: 84px;
    height: 84px;
    margin: 0 auto 20px;

    svg {
        width: 100%;
        height: 100%;
        fill: none;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    circle {
        stroke: #24924f;
        stroke-width: 2.5;
        fill: #e6f5ec;
        stroke-dasharray: 151;
        stroke-dashoffset: 151;
        animation: draw-circle 0.7s $ease forwards;
    }

    path {
        stroke: #24924f;
        stroke-width: 3.5;
        stroke-dasharray: 40;
        stroke-dashoffset: 40;
        animation: draw-check 0.45s 0.55s $ease forwards;
    }
}

@keyframes draw-circle {
    to {
        stroke-dashoffset: 0;
    }
}

@keyframes draw-check {
    to {
        stroke-dashoffset: 0;
    }
}

.confirm-title {
    max-width: 680px;
    margin: 0 auto 14px;
    font-family: $font-heading;
    font-size: clamp(1.7rem, 1.3rem + 1.4vw, 2.4rem);
    color: $ink;
}

.confirm-text {
    max-width: 620px;
    margin: 0 auto 26px;
    font-size: $text-lead;
    color: $text;
}

.ref-box {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 10px 18px;
    padding: 16px 18px 16px 24px;
    border: 1.5px dashed $gold;
    border-radius: $radius;
    background: #f8efd9;

    span {
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.16em;
        text-transform: uppercase;
        color: $gold-600;
        user-select: none;
    }

    strong {
        font-family: 'SFMono-Regular', Menlo, Consolas, monospace;
        font-size: $text-title-sm;
        letter-spacing: 0.08em;
        color: $navy;
    }

    @media (max-width: $mobile-md) {
        padding: 14px 16px;
    }
}

.boarding-pass.flow-card {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    align-items: center;
    gap: 40px;
    margin-bottom: 24px;
    padding: 32px 40px;
    border: 0;
    border-left: 6px solid $gold;
    border-radius: 20px;
    background: $navy;
    box-shadow: $shadow;

    .step-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: $gold-300;
    }

    h3 {
        margin-bottom: 8px;
        font-size: 1.45rem;
        color: $white;
    }

    .muted {
        margin-bottom: 20px;
        color: rgba($white, 0.72);
    }

    .pass-list {
        dt {
            color: rgba($white, 0.65);
        }

        dd {
            color: $white;
        }
    }

    @media (max-width: $tablet-md) {
        grid-template-columns: 1fr;
        justify-items: center;
        gap: 24px;
        padding: 28px 22px;
        border-left: 0;
        border-top: 6px solid $gold;
        text-align: center;
    }
}

.boarding-pass__qr {
    padding: 12px;
    border: 1px solid $line;
    border-radius: $radius;
    background: $white;
}

.boarding-pass__body {
    @media (max-width: $tablet-md) {
        width: 100%;
    }
}

.qr-code {
    display: block;
    width: 220px;
    height: 220px;
}

.pass-list {
    display: flex;
    flex-wrap: wrap;
    gap: 14px 36px;
    margin-bottom: 22px;
    padding: 16px 0;
    border-block: 1px dashed rgba($gold, 0.6);

    dt {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: rgba($white, 0.6);
    }

    dd {
        margin: 2px 0 0;
        font-weight: 600;
        color: $white;
        overflow-wrap: anywhere;
    }

    div:first-child dd {
        white-space: nowrap;
    }
}

.confirm-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 24px;
    margin-bottom: 24px;

    .review-boat {
        grid-template-columns: 1fr;
        margin-top: 0;
        padding: 0;
        border: 0;
        background: none;

        > img {
            aspect-ratio: 16 / 9;
        }
    }

    .sum-row--due dd {
        color: $gold-600;
        font-weight: 700;
    }

    @media (max-width: $tablet-lg) {
        grid-template-columns: 1fr;
    }
}

.next-steps {
    padding: 32px;
    margin-bottom: 32px;

    h3 {
        margin-bottom: 22px;
        font-family: $font-heading;
        font-size: $text-title-sm;
        color: $ink;
    }

    ol {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    li {
        display: flex;
        gap: 14px;
        align-items: flex-start;
    }

    li > span {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: $navy;
        color: $gold;
    }

    strong {
        color: $ink;
    }

    p {
        margin: 2px 0 0;
        font-size: $text-sm;
        color: $muted;
    }

    @media (max-width: $tablet-lg) {
        ol {
            grid-template-columns: 1fr;
            gap: 18px;
        }
    }
}

.confirm-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 14px;

    @media (max-width: $mobile-md) {
        .btn-gold,
        .btn-outline,
        .btn-ghost {
            width: 100%;
        }
    }
}

@media print {
    @page {
        margin: 8mm;
    }

    .site-top,
    .site-footer,
    .flow-back,
    .stepper,
    .confirm-actions,
    #copyRef,
    .boarding-pass .btn-gold,
    .boarding-pass .btn-sm {
        display: none !important;
    }

    body {
        background: $white;
        font-size: 12px;
    }

    .page-main {
        padding-top: 0;
    }

    .flow-page {
        padding-bottom: 0;
        max-width: none;
    }

    .flow-page > .container,
    .flow-hero > .container {
        max-width: none !important;
        width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }

    .flow-hero {
        background: none;
        border: 0;
        margin: 0;
        padding: 0 0 12px;
    }

    .flow-title {
        margin-bottom: 0;
        font-size: 1.4rem;
    }

    .flow-card {
        box-shadow: none !important;
        break-inside: avoid;
    }

    .confirm-hero {
        padding: 16px 20px;
        margin-bottom: 12px;
    }

    .confirm-icon {
        display: none;
    }

    .confirm-text {
        margin-bottom: 14px;
    }

    .confirm-grid {
        grid-template-columns: 1fr 1fr !important;
        gap: 12px;
    }

    .boarding-pass {
        grid-template-columns: auto minmax(0, 1fr) !important;
        justify-items: stretch !important;
        gap: 20px !important;
        margin-bottom: 12px;
        padding: 16px 20px !important;
        border: 1px solid $line !important;
        border-left: 6px solid $gold !important;
        background: $white !important;
        text-align: left !important;

        * {
            color: $navy !important;
        }

        .muted {
            display: none;
        }

        h3 {
            font-size: 1.15rem;
        }
    }

    .qr-code {
        width: 150px;
        height: 150px;
    }

    .pass-list {
        display: flex !important;
        margin-bottom: 0;
    }

    .next-steps {
        padding: 20px;
        margin-bottom: 0;
    }
}
</style>
