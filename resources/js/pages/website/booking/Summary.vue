<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { privacy, terms } from '@/routes/legal';
import {
    confirmation as bookingConfirmation,
    create as bookingCreate,
    visitorInformation,
} from '@/routes/booking';
import type { WebsiteBookingPageProps } from '@/types';
import BookingFlowHero from '@/website/components/BookingFlowHero.vue';
import { demoVisitor } from '@/website/data/booking';
import { toISODate } from '@/website/utils/availability';
import { generateBookingReference } from '@/website/utils/boardingQr';
import {
    calcPrice,
    formatBookingDate,
    formatMoney,
    guestText,
} from '@/website/utils/bookingPrice';
import {
    bookingDraftUrlQuery,
    draftFromProps,
} from '@/website/utils/bookingDraftQuery';

const props = withDefaults(defineProps<WebsiteBookingPageProps>(), {
    boat: null,
    experience: null,
    experiences: () => [],
    availability: () => ({}),
    date: null,
    adults: null,
    children: null,
});

const boat = computed(() => props.experience ?? undefined);

const draft = computed(() => draftFromProps(props));

const boatQuery = computed(() =>
    bookingDraftUrlQuery(boat.value?.slug, draft.value),
);

const price = computed(() => {
    if (!boat.value) {
        return null;
    }

    return calcPrice(
        boat.value.priceAdult,
        boat.value.priceChild,
        draft.value,
        boat.value.deposit,
        boat.value,
    );
});

const confirmationHref = computed(() => {
    const date = draft.value.date ?? toISODate(new Date());
    const reference = generateBookingReference(date);

    return bookingConfirmation.url(
        bookingDraftUrlQuery(boat.value?.slug, draft.value, { ref: reference }),
    );
});

const visitor = demoVisitor;
</script>

<template>
    <div class="flow-page">
        <Head title="Booking summary" />

        <BookingFlowHero
            title="Final preview"
            :back-href="visitorInformation.url(boatQuery)"
            back-label="Back to your details"
            :current-step="3"
            :boat-slug="boat?.slug"
        />

        <div class="container">
            <div v-if="!boat" class="state-card flow-card">
                <i class="icon-ship" aria-hidden="true"></i>
                <h2>No booking in progress</h2>
                <p>
                    Choose a boat to start your booking. It only takes a minute.
                </p>
                <Link :href="bookingCreate()" class="btn-gold">
                    Discover our boats
                    <i class="icon-arrow-right" aria-hidden="true"></i>
                </Link>
            </div>

            <div v-else class="flow-layout">
                <div class="flow-main">
                    <section class="flow-card review-card">
                        <span class="step-label">Step 4 · Final preview</span>
                        <h2 class="step-title">Please review your booking</h2>
                        <p class="muted">
                            Check every detail before you confirm. You can still
                            change anything.
                        </p>

                        <div class="review-boat">
                            <img :src="boat.gallery[0]" :alt="boat.name" />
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
                                        {{ boat.vessel }} · up to
                                        {{ boat.capacity }} guests
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <section class="flow-card review-card">
                        <header class="review-head">
                            <h3>
                                <i class="icon-calendar" aria-hidden="true"></i>
                                Booking details
                            </h3>
                            <Link
                                :href="bookingCreate.url(boatQuery)"
                                class="link-btn"
                            >
                                <i class="icon-edit" aria-hidden="true"></i>
                                Edit
                            </Link>
                        </header>
                        <dl class="info-list">
                            <div class="info-row">
                                <dt>Date</dt>
                                <dd>
                                    <strong>{{
                                        formatBookingDate(draft.date)
                                    }}</strong>
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>Time</dt>
                                <dd>
                                    {{ boat.time }}
                                    <span class="muted"
                                        >({{ boat.duration }})</span
                                    >
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>Guests</dt>
                                <dd>
                                    {{ guestText(draft, boat) }}
                                    <span class="muted"
                                        >· {{ price?.guests }} in total</span
                                    >
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>Departure</dt>
                                <dd>{{ boat.departure }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="flow-card review-card">
                        <header class="review-head">
                            <h3>
                                <i class="icon-user" aria-hidden="true"></i>
                                Guest details
                            </h3>
                            <Link
                                :href="visitorInformation.url(boatQuery)"
                                class="link-btn"
                            >
                                <i class="icon-edit" aria-hidden="true"></i>
                                Edit
                            </Link>
                        </header>
                        <dl class="info-list">
                            <div class="info-row">
                                <dt>Name</dt>
                                <dd>
                                    {{ visitor.firstName }}
                                    {{ visitor.lastName }}
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>Email</dt>
                                <dd>{{ visitor.email }}</dd>
                            </div>
                            <div class="info-row">
                                <dt>Phone</dt>
                                <dd>{{ visitor.phone }}</dd>
                            </div>
                            <div class="info-row">
                                <dt>Address</dt>
                                <dd>
                                    {{ visitor.street }}<br />
                                    {{ visitor.postalCity }}<br />
                                    {{ visitor.country }}
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>How did you hear about us?</dt>
                                <dd>{{ visitor.referral }}</dd>
                            </div>
                            <div class="info-row">
                                <dt>Special requests</dt>
                                <dd>
                                    <span v-if="visitor.requests">{{
                                        visitor.requests
                                    }}</span>
                                    <span v-else class="muted">None</span>
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>Newsletter</dt>
                                <dd>
                                    {{
                                        visitor.newsletter
                                            ? 'Yes, send me new experiences (double opt-in)'
                                            : 'No'
                                    }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section class="flow-card review-card">
                        <header class="review-head">
                            <h3>
                                <i
                                    class="icon-cloud-sun"
                                    aria-hidden="true"
                                ></i>
                                Weather &amp; cancellation
                            </h3>
                        </header>
                        <ul class="policy-list">
                            <li v-for="item in boat.policy" :key="item">
                                <i class="icon-check" aria-hidden="true"></i>
                                {{ item }}
                            </li>
                        </ul>
                    </section>
                </div>

                <aside class="flow-aside" aria-label="Price overview">
                    <div class="summary-card flow-card">
                        <div class="summary-card__body">
                            <h2 class="summary-card__title">Price overview</h2>
                            <dl class="sum-list">
                                <div class="sum-row">
                                    <dt>Date</dt>
                                    <dd>
                                        {{ formatBookingDate(draft.date) }}
                                    </dd>
                                </div>
                                <div class="sum-row">
                                    <dt>Guests</dt>
                                    <dd>{{ guestText(draft, boat) }}</dd>
                                </div>
                                <div class="sum-row">
                                    <dt>Time</dt>
                                    <dd>{{ boat.time }}</dd>
                                </div>
                            </dl>
                            <dl v-if="price" class="sum-lines">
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
                            <dl v-if="price" class="sum-totals">
                                <div class="sum-row sum-row--total">
                                    <dt>Total price</dt>
                                    <dd>{{ formatMoney(price.total) }}</dd>
                                </div>
                                <div class="sum-row">
                                    <dt>
                                        Online deposit ({{
                                            price.depositLabel
                                        }})
                                    </dt>
                                    <dd>
                                        {{ formatMoney(price.deposit) }}
                                    </dd>
                                </div>
                                <div class="sum-row">
                                    <dt>Pay on board (cash or card)</dt>
                                    <dd>
                                        {{ formatMoney(price.onBoard) }}
                                    </dd>
                                </div>
                            </dl>
                            <div v-if="price" class="sum-today">
                                <span>Due today</span>
                                <strong>{{
                                    formatMoney(price.deposit)
                                }}</strong>
                            </div>
                            <Link
                                :href="confirmationHref"
                                class="btn-gold btn-block btn-lg"
                            >
                                Confirm booking
                            </Link>
                            <p class="legal">
                                By booking you accept our
                                <Link :href="terms()" class="link-btn"
                                    >Terms and conditions</Link
                                >
                                and our
                                <Link :href="privacy()" class="link-btn"
                                    >Privacy policy</Link
                                >.
                            </p>
                            <p class="legal">
                                Leisure services with a fixed date have no
                                14-day withdrawal right. By continuing you agree
                                that booking and intermediary services start
                                immediately.
                            </p>
                        </div>
                    </div>
                </aside>
            </div>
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
</style>
