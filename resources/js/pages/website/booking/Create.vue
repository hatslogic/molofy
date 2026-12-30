<script setup lang="ts">
import { Head, Link, useForm, useHttp } from '@inertiajs/vue3';
import { storeToRefs } from 'pinia';
import { computed, ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import BookingController from '@/actions/App/Modules/Website/Http/Controllers/BookingController';
import { index as boatsIndex, show as boatShow } from '@/routes/boats';
import type { WebsiteBookingPageProps, WebsiteBookingQuote } from '@/types';
import AvailabilityCalendar from '@/website/components/AvailabilityCalendar.vue';
import BoatGrid from '@/website/components/BoatGrid.vue';
import BookingFlowHero from '@/website/components/BookingFlowHero.vue';
import BookingSummaryCard from '@/website/components/BookingSummaryCard.vue';
import EmphasisText from '@/website/components/EmphasisText.vue';
import {
    categoryLabels,
    type BookingDraft,
} from '@/website/utils/bookingPrice';
import {
    consumeHistoryRestore,
    useBookingDraft,
} from '@/website/stores/bookingDraft';
import {
    firstAvailableDate,
    getAvailability,
    toISODate,
} from '@/website/utils/availability';

const { t } = useTranslations();

const props = withDefaults(defineProps<WebsiteBookingPageProps>(), {
    boat: null,
    experience: null,
    experiences: () => [],
    availability: () => ({}),
    date: null,
    adults: null,
    children: null,
});

const bookingDraft = useBookingDraft();
const { date: selectedDate, adults, children } = storeToRefs(bookingDraft);

const boat = computed(() => {
    if (!props.experience) {
        return undefined;
    }

    const day = selectedDate.value
        ? props.availability[selectedDate.value]
        : undefined;

    return { ...props.experience, time: day?.time || props.experience.time };
});

const currentBoatSlug = computed(
    () => props.boat ?? props.experience?.slug ?? null,
);

const draft = computed<BookingDraft>(() => ({
    date: selectedDate.value,
    adults: adults.value,
    children: children.value,
}));

bookingDraft.syncSelection({
    boatSlug: currentBoatSlug.value,
    date: props.date,
    adults: props.adults,
    children: props.children,
    preserveStored: consumeHistoryRestore(),
});

const form = useForm({
    boat: props.boat ?? '',
    date: selectedDate.value ?? '',
    adults: adults.value,
    children: children.value,
});

const quoteHttp = useHttp<
    { boat: string; adults: number; children: number; date: string | null },
    WebsiteBookingQuote
>({
    boat: '',
    adults: 1,
    children: 0,
    date: null,
});

const liveQuote = ref<WebsiteBookingQuote | null>(null);

/**
 * Fetch a server quote for the current boat, date, and guest counts.
 */
const fetchQuote = async (): Promise<void> => {
    if (!boat.value) {
        liveQuote.value = null;
        return;
    }

    quoteHttp.boat = boat.value.slug;
    quoteHttp.adults = adults.value;
    quoteHttp.children = children.value;
    quoteHttp.date = selectedDate.value;

    try {
        const response = await quoteHttp.get(
            BookingController.quote.url({
                query: {
                    boat: boat.value.slug,
                    adults: adults.value,
                    children: children.value,
                    ...(selectedDate.value ? { date: selectedDate.value } : {}),
                },
            }),
        );

        liveQuote.value = response ?? null;
    } catch {
        liveQuote.value = null;
    }
};

watch(
    [() => boat.value?.slug ?? null, selectedDate, adults, children],
    () => {
        void fetchQuote();
    },
    { immediate: true },
);

const labels = computed(() => {
    const base = categoryLabels(boat.value);

    return {
        adultLabel:
            base.adultLabel === 'Adults' ? t('Adults') : base.adultLabel,
        childLabel:
            base.childLabel === 'Children' ? t('Children') : base.childLabel,
    };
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
        getAvailability(
            selectedDate.value,
            props.availability,
            boat.value.capacity,
        ).free,
    );
});

const totalGuests = computed(() => adults.value + children.value);

/**
 * Drop a restored date that is no longer bookable and clamp guests to the
 * spots free on the selected date.
 */
const validateRestoredDraft = (): void => {
    if (!boat.value) {
        return;
    }

    if (
        selectedDate.value &&
        getAvailability(
            selectedDate.value,
            props.availability,
            boat.value.capacity,
        ).free === 0
    ) {
        bookingDraft.clearDate();
    }

    const limit = maxGuests.value;

    if (limit > 0 && totalGuests.value > limit) {
        if (adults.value > limit) {
            adults.value = limit;
        }

        if (adults.value + children.value > limit) {
            children.value = Math.max(0, limit - adults.value);
        }
    }
};

/**
 * Prefill the first bookable date when none is selected yet.
 */
const ensureDefaultDate = (): void => {
    if (!boat.value || selectedDate.value) {
        return;
    }

    selectedDate.value = toISODate(
        firstAvailableDate(props.availability ?? {}, boat.value.capacity),
    );
};

validateRestoredDraft();
ensureDefaultDate();

watch(currentBoatSlug, () => {
    bookingDraft.syncSelection({
        boatSlug: currentBoatSlug.value,
        date: props.date,
        adults: props.adults,
        children: props.children,
    });
    validateRestoredDraft();
    ensureDefaultDate();
});

const canContinue = computed(
    () =>
        Boolean(boat.value?.slug) &&
        Boolean(selectedDate.value) &&
        totalGuests.value >= 1 &&
        totalGuests.value <= maxGuests.value &&
        maxGuests.value > 0,
);

const guestNote = computed(() => {
    if (!boat.value) {
        return '';
    }

    if (!selectedDate.value) {
        return t('Max. {capacity} guests in total', {
            capacity: boat.value.capacity,
        });
    }

    const free = maxGuests.value;

    if (free === 1) {
        return t(
            'Max. {capacity} guests in total · {free} spot free on selected date',
            { capacity: boat.value.capacity, free },
        );
    }

    return t(
        'Max. {capacity} guests in total · {free} spots free on selected date',
        { capacity: boat.value.capacity, free },
    );
});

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

const continueBooking = (): void => {
    if (!canContinue.value || !boat.value) {
        return;
    }

    bookingDraft.setSelection({
        boatSlug: boat.value.slug,
        date: selectedDate.value,
        adults: adults.value,
        children: children.value,
    });

    form.boat = boat.value.slug;
    form.date = selectedDate.value ?? '';
    form.adults = adults.value;
    form.children = children.value;

    form.post(BookingController.storeDraft.url());
};
</script>

<template>
    <div class="flow-page">
        <Head :title="t('Book an Experience')" />

        <BookingFlowHero
            :title="t('Book an Experience')"
            :back-href="backHref"
            :back-label="boat ? t('Back to Boat Details') : t('Back to Boats')"
            :current-step="boat ? 1 : 0"
            :boat-slug="boat?.slug"
        />

        <div class="container">
            <template v-if="!boat">
                <div class="section-head chooser-head">
                    <span class="eyebrow">{{ t('Choose a Boat') }}</span>
                    <h2 class="section-title">
                        <EmphasisText
                            :text="
                                t('Which boat would you like to <em>book?</em>')
                            "
                        />
                    </h2>
                    <p class="section-text">
                        {{
                            t(
                                'Pick one of our experiences to start your booking.',
                            )
                        }}
                    </p>
                </div>
                <BoatGrid :boats="experiences" book />
            </template>

            <div v-else class="flow-layout">
                <div class="flow-main">
                    <section
                        class="flow-card step-card"
                        aria-labelledby="stepDateTitle"
                    >
                        <span class="step-label">{{ t('Step 1') }}</span>
                        <h2 class="step-title" id="stepDateTitle">
                            {{ t('Choose a Date') }}
                        </h2>
                        <AvailabilityCalendar
                            v-model="selectedDate"
                            :capacity="boat.capacity"
                            :availability="availability"
                            :compact="false"
                        />
                        <div class="time-block">
                            <h3 class="block-title">
                                {{ t('Time & Duration') }}
                            </h3>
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
                        <span class="step-label">{{ t('Step 2') }}</span>
                        <h2 class="step-title" id="stepGuestsTitle">
                            {{ t('How Many Guests?') }}
                        </h2>

                        <div class="guest-row">
                            <div class="counter">
                                <button
                                    type="button"
                                    class="counter__btn"
                                    :aria-label="
                                        t('Decrease {label}', {
                                            label: labels.adultLabel,
                                        })
                                    "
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
                                    <span>{{ labels.adultLabel }}</span>
                                    <small v-if="boat.adultAgeRange">{{
                                        t('(ages {range})', {
                                            range: boat.adultAgeRange,
                                        })
                                    }}</small>
                                </div>
                                <button
                                    type="button"
                                    class="counter__btn"
                                    :aria-label="
                                        t('Increase {label}', {
                                            label: labels.adultLabel,
                                        })
                                    "
                                    :disabled="totalGuests >= maxGuests"
                                    @click="adjustGuests('adults', 1)"
                                >
                                    <i class="icon-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p class="guest-price">
                                {{
                                    liveQuote
                                        ? `${liveQuote.adult.formatted} ${t('per {category}', { category: labels.adultLabel.toLowerCase() })}`
                                        : ''
                                }}
                            </p>
                        </div>

                        <div class="guest-row">
                            <div class="counter">
                                <button
                                    type="button"
                                    class="counter__btn"
                                    :aria-label="
                                        t('Decrease {label}', {
                                            label: labels.childLabel,
                                        })
                                    "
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
                                    <span>{{ labels.childLabel }}</span>
                                    <small v-if="boat.childAgeRange">{{
                                        t('(ages {range})', {
                                            range: boat.childAgeRange,
                                        })
                                    }}</small>
                                </div>
                                <button
                                    type="button"
                                    class="counter__btn"
                                    :aria-label="
                                        t('Increase {label}', {
                                            label: labels.childLabel,
                                        })
                                    "
                                    :disabled="totalGuests >= maxGuests"
                                    @click="adjustGuests('children', 1)"
                                >
                                    <i class="icon-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p class="guest-price">
                                {{
                                    liveQuote
                                        ? `${liveQuote.child.formatted} ${t('per {category}', { category: labels.childLabel.toLowerCase() })}`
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
                            {{ t('Boat Details') }}
                        </Link>
                    </div>
                </div>

                <aside class="flow-aside" :aria-label="t('Booking Overview')">
                    <BookingSummaryCard
                        :boat="boat"
                        :draft="draft"
                        :quote="liveQuote"
                    >
                        <p
                            v-if="
                                form.errors.date ||
                                form.errors.boat ||
                                form.errors.adults ||
                                form.errors.children
                            "
                            class="field-error"
                            role="alert"
                        >
                            {{
                                form.errors.date ||
                                form.errors.boat ||
                                form.errors.adults ||
                                form.errors.children
                            }}
                        </p>
                        <button
                            type="button"
                            class="btn-gold btn-block btn-lg"
                            :disabled="!canContinue || form.processing"
                            @click="continueBooking"
                        >
                            {{ t('Continue') }}
                            <i class="icon-arrow-right" aria-hidden="true"></i>
                        </button>
                    </BookingSummaryCard>
                </aside>
            </div>
        </div>
    </div>
</template>

<style lang="scss">
@use '../../../website/scss/variables' as *;

.field-error {
    margin: 0 0 12px;
    font-size: 12px;
    color: #b42318;
}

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
