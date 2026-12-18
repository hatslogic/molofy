<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AvailabilityCalendar from './AvailabilityCalendar.vue';
import BookingController from '@/actions/App/Modules/Website/Http/Controllers/BookingController';
import type { WebsiteAvailabilityMap, WebsiteExperienceDetail } from '@/types';
import { getAvailability } from '@/website/utils/availability';
import { depositLabel } from '@/website/utils/bookingPrice';

const props = withDefaults(
    defineProps<{
        boat: WebsiteExperienceDetail;
        availability?: WebsiteAvailabilityMap;
    }>(),
    {
        availability: () => ({}),
    },
);

const selectedDate = defineModel<string | null>('date', { default: null });
const rootEl = ref<HTMLElement | null>(null);
const bookingError = ref('');
const booking = ref(false);

const startData = computed(() => ({
    boat: props.boat.slug,
    date: selectedDate.value ?? '',
    adults: 1,
    children: 0,
}));

const selectedSummary = computed(() => {
    if (!selectedDate.value) {
        return null;
    }

    const free = getAvailability(
        selectedDate.value,
        props.availability,
        props.boat.capacity,
    ).free;

    if (free <= 0) {
        return null;
    }

    const dateLabel = new Date(
        `${selectedDate.value}T12:00:00`,
    ).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    return {
        dateLabel,
        freeLabel: `${free} ${free === 1 ? 'spot' : 'spots'}`,
    };
});

watch(selectedDate, () => {
    bookingError.value = '';
});

/**
 * Scroll the booking card into view (e.g. after a mobile-bar validation error).
 */
function focusCard(): void {
    rootEl.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

/**
 * Start the booking wizard when the selected date has free seats.
 */
function book(): void {
    if (booking.value) {
        return;
    }

    bookingError.value = '';

    if (!selectedSummary.value) {
        bookingError.value = selectedDate.value
            ? 'This departure is fully booked. Please choose another date.'
            : 'Choose a green date to prefill your booking.';
        focusCard();

        return;
    }

    booking.value = true;

    router.post(BookingController.start.url(), startData.value, {
        onFinish: () => {
            booking.value = false;
        },
        onError: (errors) => {
            bookingError.value =
                errors.date ||
                errors.adults ||
                errors.boat ||
                'This departure is fully booked. Please choose another date.';
            focusCard();
        },
    });
}

defineExpose({ rootEl, book });
</script>

<template>
    <div ref="rootEl" class="book-card card" id="bookCard">
        <p class="book-card__price">
            <strong>{{ boat.priceAdult }}</strong>
            <span>per person</span>
        </p>

        <dl class="book-card__facts">
            <div>
                <dt>Time</dt>
                <dd>
                    {{ boat.time }}
                    <small>{{ boat.duration }}</small>
                </dd>
            </div>
            <div>
                <dt>Departure harbour</dt>
                <dd>{{ boat.location }}</dd>
            </div>
            <div>
                <dt>Max. guests</dt>
                <dd>{{ boat.capacity }} people</dd>
            </div>
            <div>
                <dt>Languages</dt>
                <dd>{{ boat.languages.join(' · ') }}</dd>
            </div>
        </dl>

        <ul class="pill-list">
            <li v-for="item in boat.included" :key="item">
                <i class="icon-check" aria-hidden="true"></i>
                {{ item }}
            </li>
        </ul>

        <div class="book-card__cal">
            <p class="book-card__label">Check availability</p>
            <AvailabilityCalendar
                v-model="selectedDate"
                :capacity="boat.capacity"
                :availability="availability"
                compact
            />
            <p class="book-card__selected" aria-live="polite">
                <template v-if="selectedSummary">
                    <i class="icon-calendar" aria-hidden="true"></i>
                    <span>
                        <strong>{{ selectedSummary.dateLabel }}</strong>
                        · {{ selectedSummary.freeLabel }}
                    </span>
                </template>
                <span v-else class="muted"
                    >Choose a green date to prefill your booking.</span
                >
            </p>
            <p v-if="bookingError" class="book-card__error" role="alert">
                {{ bookingError }}
            </p>
        </div>

        <button
            type="button"
            class="btn-gold btn-block btn-lg"
            id="bookBtn"
            :disabled="booking"
            @click="book"
        >
            Book this boat
            <i class="icon-arrow-right" aria-hidden="true"></i>
        </button>

        <ul class="trust-list">
            <li>
                <i class="icon-badge-check" aria-hidden="true"></i>
                Handpicked experience
            </li>
            <li>
                <i class="icon-wallet" aria-hidden="true"></i>
                {{ depositLabel(boat.deposit) }} deposit · remainder on board
            </li>
            <li>
                <i class="icon-globe" aria-hidden="true"></i>
                Crew speaks {{ boat.languages.join(', ') }}
            </li>
            <li>
                <i class="icon-cloud-sun" aria-hidden="true"></i>
                If the provider cancels because of bad weather, MOLOFY helps
                with a refund or rebooking.
            </li>
        </ul>
    </div>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.card {
    background: $white;
    border: 1px solid $line;
    border-radius: $radius;
    box-shadow: 0 8px 20px -16px rgba($navy, 0.25);
}

.book-card {
    padding: 30px;
    border-radius: 18px;
    box-shadow: $shadow;

    @media (max-width: $tablet-md) {
        padding: 24px 20px;
    }
}

.book-card__price {
    display: flex;
    align-items: baseline;
    gap: 10px;
    margin: 0 0 16px;

    strong {
        font-family: $font-body;
        font-size: 2.4rem;
        line-height: 1;
        color: $ink;
    }

    span {
        color: $muted;
        font-size: $text-sm;
    }
}

.book-card__facts {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px 16px;
    margin: 0 0 18px;
    padding: 16px 0;
    border-block: 1px solid $line;

    dt {
        font-size: 12px;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: $muted;
    }

    dd {
        margin: 0;
        color: $ink;
        font-weight: 600;
        font-size: $text-md;
    }

    small {
        font-weight: 400;
        color: $muted;
    }
}

.pill-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 0 0 20px;
    padding: 0;
    list-style: none;

    li {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 14px;
        border: 1px solid $gold-300;
        border-radius: 999px;
        background: $cream-100;
        color: $ink;
        font-size: 13.5px;
    }

    [class^='icon-'] {
        color: $gold-600;
    }
}

.book-card__cal {
    margin-bottom: 20px;
    padding: 16px;
    border: 1px solid $line;
    border-radius: $radius;
    background: $cream;
}

.book-card__label {
    margin: 0 0 10px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: $gold-600;
}

.book-card__selected {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 12px 0 0;
    font-size: 13px;

    [class^='icon-'] {
        color: $gold-600;
    }
}

.book-card__error {
    margin: 10px 0 0;
    font-size: 13px;
    color: #b42318;
}

.btn-block {
    width: 100%;
}

.btn-lg {
    padding: 17px 30px;
    font-size: $text-sm;
}

.trust-list {
    display: grid;
    gap: 10px 14px;
    margin: 20px 0 0;
    padding: 0;
    list-style: none;
    font-size: 14px;
    color: $muted;

    li {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        line-height: 1.4;
    }

    [class^='icon-'] {
        color: $gold-600;
        margin-top: 1px;
    }
}
</style>
