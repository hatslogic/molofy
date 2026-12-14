<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { index as boatsIndex, show as boatShow } from '@/routes/boats';
import { visitorInformation } from '@/routes/booking';
import AvailabilityCalendar from '@/website/components/AvailabilityCalendar.vue';
import BoatGrid from '@/website/components/BoatGrid.vue';
import BookingFlowHero from '@/website/components/BookingFlowHero.vue';
import BookingSummaryCard from '@/website/components/BookingSummaryCard.vue';
import { getBoatDetail } from '@/website/data/boats';
import { featuredBoats } from '@/website/data/home';
import {
    calcPrice,
    formatMoney,
    type BookingDraft,
} from '@/website/utils/bookingPrice';
import { getAvailability } from '@/website/utils/availability';

const props = withDefaults(
    defineProps<{
        boat?: string | null;
    }>(),
    {
        boat: null,
    },
);

const boat = computed(() =>
    props.boat ? getBoatDetail(props.boat) : undefined,
);

const selectedDate = ref<string | null>(null);
const adults = ref(2);
const children = ref(0);

const draft = computed<BookingDraft>(() => ({
    date: selectedDate.value,
    adults: adults.value,
    children: children.value,
}));

const price = computed(() => {
    if (!boat.value) {
        return null;
    }

    return calcPrice(boat.value.priceAdult, boat.value.priceChild, draft.value);
});

const maxGuests = computed(() => {
    if (!boat.value) {
        return 0;
    }

    if (!selectedDate.value) {
        return boat.value.capacity;
    }

    return Math.min(
        boat.value.capacity,
        getAvailability(boat.value.id, boat.value.capacity, selectedDate.value)
            .free,
    );
});

const totalGuests = computed(() => adults.value + children.value);

const guestNote = computed(() => {
    if (!boat.value) {
        return '';
    }

    if (!selectedDate.value) {
        return `Max. ${boat.value.capacity} guests in total`;
    }

    const free = maxGuests.value;
    const spots = free === 1 ? 'spot' : 'spots';

    return `Max. ${boat.value.capacity} guests in total · ${free} ${spots} free on selected date`;
});

const boatQuery = computed(() =>
    boat.value ? { query: { boat: boat.value.slug } } : undefined,
);

const continueHref = computed(() => visitorInformation.url(boatQuery.value));

const backHref = computed(() =>
    boat.value ? boatShow.url(boat.value.slug) : boatsIndex.url(),
);

function adjustGuests(key: 'adults' | 'children', dir: number): void {
    const min = key === 'adults' ? 1 : 0;
    const current = key === 'adults' ? adults.value : children.value;
    const next = current + dir;
    const nextTotal = totalGuests.value + dir;

    if (next < min || (dir > 0 && nextTotal > maxGuests.value)) {
        return;
    }

    if (key === 'adults') {
        adults.value = next;
    } else {
        children.value = next;
    }
}
</script>

<template>
    <div class="flow-page">
        <Head title="Book an experience" />

        <BookingFlowHero
            title="Book an experience"
            :back-href="backHref"
            :back-label="boat ? 'Back to boat details' : 'Back to boats'"
            :current-step="boat ? 1 : 0"
            :boat-slug="boat?.slug"
        />

        <div class="container">
            <template v-if="!boat">
                <div class="section-head chooser-head">
                    <span class="eyebrow">Choose a boat</span>
                    <h2 class="section-title">
                        Which boat would you like to <em>book?</em>
                    </h2>
                    <p class="section-text">
                        Pick one of our experiences to start your booking.
                    </p>
                </div>
                <BoatGrid :boats="featuredBoats" book />
            </template>

            <div v-else class="flow-layout">
                <div class="flow-main">
                    <section
                        class="flow-card step-card"
                        aria-labelledby="stepDateTitle"
                    >
                        <span class="step-label">Step 1</span>
                        <h2 class="step-title" id="stepDateTitle">
                            Choose a date
                        </h2>
                        <AvailabilityCalendar
                            v-model="selectedDate"
                            :boat-id="boat.id"
                            :capacity="boat.capacity"
                            :compact="false"
                        />
                        <div class="time-block">
                            <h3 class="block-title">Time &amp; duration</h3>
                            <p class="time-info">
                                <i class="icon-clock" aria-hidden="true"></i>
                                <strong>{{ boat.time }}</strong>
                                <span>{{ boat.duration }}</span>
                            </p>
                        </div>
                    </section>

                    <section
                        class="flow-card step-card"
                        aria-labelledby="stepGuestsTitle"
                    >
                        <span class="step-label">Step 2</span>
                        <h2 class="step-title" id="stepGuestsTitle">
                            How many guests?
                        </h2>

                        <div class="guest-row">
                            <div class="counter">
                                <button
                                    type="button"
                                    class="counter__btn"
                                    aria-label="Decrease adults"
                                    :disabled="adults <= 1"
                                    @click="adjustGuests('adults', -1)"
                                >
                                    <i
                                        class="icon-minus"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                                <div class="counter__value">
                                    <output aria-live="polite">{{
                                        adults
                                    }}</output>
                                    <span>Adults</span>
                                    <small>(ages 9–99)</small>
                                </div>
                                <button
                                    type="button"
                                    class="counter__btn"
                                    aria-label="Increase adults"
                                    :disabled="totalGuests >= maxGuests"
                                    @click="adjustGuests('adults', 1)"
                                >
                                    <i class="icon-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p class="guest-price">
                                {{
                                    price
                                        ? `${formatMoney(price.adultPrice)} per person`
                                        : ''
                                }}
                            </p>
                        </div>

                        <div class="guest-row">
                            <div class="counter">
                                <button
                                    type="button"
                                    class="counter__btn"
                                    aria-label="Decrease children"
                                    :disabled="children <= 0"
                                    @click="adjustGuests('children', -1)"
                                >
                                    <i
                                        class="icon-minus"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                                <div class="counter__value">
                                    <output aria-live="polite">{{
                                        children
                                    }}</output>
                                    <span>Children</span>
                                    <small>(ages 2–8)</small>
                                </div>
                                <button
                                    type="button"
                                    class="counter__btn"
                                    aria-label="Increase children"
                                    :disabled="totalGuests >= maxGuests"
                                    @click="adjustGuests('children', 1)"
                                >
                                    <i class="icon-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p class="guest-price">
                                {{
                                    price
                                        ? `${formatMoney(price.childPrice)} per child`
                                        : ''
                                }}
                            </p>
                        </div>

                        <p class="hint">
                            <i class="icon-users" aria-hidden="true"></i>
                            <span>{{ guestNote }}</span>
                        </p>
                    </section>

                    <div class="flow-actions">
                        <Link :href="backHref" class="btn-ghost">
                            <i class="icon-arrow-left" aria-hidden="true"></i>
                            Boat details
                        </Link>
                    </div>
                </div>

                <aside class="flow-aside" aria-label="Booking overview">
                    <BookingSummaryCard :boat="boat" :draft="draft">
                        <Link
                            :href="continueHref"
                            class="btn-gold btn-block btn-lg"
                        >
                            Continue
                            <i class="icon-arrow-right" aria-hidden="true"></i>
                        </Link>
                    </BookingSummaryCard>
                </aside>
            </div>
        </div>
    </div>
</template>

<style lang="scss">
@use '../../../website/scss/variables' as *;

.block-title {
    margin: 30px 0 14px;
    padding-top: 26px;
    border-top: 1px solid $line;
    font-family: $font-body;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: $navy-700;
}

.time-info {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 12px;
    margin: 0;
    color: $ink;

    [class^='icon-'] {
        color: $gold-600;
    }

    span {
        color: $muted;
        font-size: $text-sm;
    }
}

.hint {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 14px 0 0;
    font-size: $text-sm;
    color: $muted;

    strong {
        color: $ink;
    }

    [class^='icon-'] {
        color: $gold-600;
    }
}

.guest-row {
    display: flex;
    align-items: center;
    gap: 32px;
    padding: 10px 0;

    & + & {
        margin-top: 8px;
        padding-top: 18px;
        border-top: 1px dashed $line;
    }

    @media (max-width: $tablet-md) {
        flex-direction: column;
        align-items: flex-start;
        gap: 6px;
    }
}

.counter {
    display: flex;
    align-items: center;
    gap: 22px;

    @media (max-width: $tablet-md) {
        gap: 16px;
    }
}

.counter__btn {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    border: 1.5px solid $navy;
    border-radius: 50%;
    background: $white;
    color: $navy;
    transition:
        background-color 0.2s,
        color 0.2s,
        opacity 0.2s,
        transform 0.15s;

    &:hover:not(:disabled) {
        background: $navy;
        color: $white;
    }

    &:active:not(:disabled) {
        transform: scale(0.94);
    }

    &:disabled {
        opacity: 0.3;
        cursor: not-allowed;
    }
}

.counter__value {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 96px;
    line-height: 1.25;

    output {
        font-family: $font-heading;
        font-size: 2rem;
        font-weight: 700;
        color: $ink;
        line-height: 1.1;
    }

    span {
        font-size: $text-sm;
        color: $navy-700;
    }

    small {
        font-size: 12px;
        color: $muted;
    }
}

.guest-price {
    margin: 0;
    font-size: $text-sm;
    color: $muted;
}

.chooser-head {
    max-width: none;
    margin-bottom: 36px;
}
</style>
