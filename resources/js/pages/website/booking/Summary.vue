<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import BookingController from '@/actions/App/Modules/Website/Http/Controllers/BookingController';
import { privacy, terms } from '@/routes/legal';
import { create as bookingCreate, visitorInformation } from '@/routes/booking';
import type { WebsiteBookingPageProps } from '@/types';
import BookingFlowHero from '@/website/components/BookingFlowHero.vue';
import {
    calcPrice,
    formatBookingDate,
    formatMoney,
    guestText,
} from '@/website/utils/bookingPrice';
import { draftFromProps } from '@/website/utils/bookingDraftQuery';

const { t } = useTranslations();

const props = withDefaults(defineProps<WebsiteBookingPageProps>(), {
    boat: null,
    experience: null,
    experiences: () => [],
    availability: () => ({}),
    date: null,
    adults: null,
    children: null,
    visitor: null,
});

const boat = computed(() => props.experience ?? undefined);
const draft = computed(() => draftFromProps(props));
const visitor = computed(() => props.visitor ?? null);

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

const form = useForm({
    boat: props.boat ?? '',
    date: draft.value.date ?? '',
    adults: draft.value.adults,
    children: draft.value.children,
    accept_terms: false,
    accept_withdrawal: false,
    // Present so server/client "visitor" validation errors are typed.
    visitor: '',
});

const confirmError = computed(
    () =>
        form.errors.date ||
        form.errors.visitor ||
        form.errors.boat ||
        form.errors.adults ||
        form.errors.children ||
        null,
);

/**
 * Confirm the pending booking from the summary step.
 */
const confirmBooking = (): void => {
    if (!visitor.value) {
        form.setError(
            'visitor',
            'Please enter your contact details before confirming.',
        );
        return;
    }

    if (!props.boat || !draft.value.date) {
        form.setError(
            'boat',
            'Please choose a boat and date before confirming.',
        );
        return;
    }

    form.boat = props.boat;
    form.date = draft.value.date;
    form.adults = draft.value.adults;
    form.children = draft.value.children;

    form.post(BookingController.store.url(), {
        preserveScroll: true,
    });
};
</script>

<template>
    <div class="flow-page">
        <Head :title="t('Booking Summary')" />

        <BookingFlowHero
            :title="t('Final Preview')"
            :back-href="visitorInformation.url()"
            :back-label="t('Back to Your Details')"
            :current-step="3"
            :boat-slug="boat?.slug ?? props.boat"
        />

        <div class="container">
            <div v-if="!boat" class="state-card flow-card">
                <i class="icon-ship" aria-hidden="true"></i>
                <h2>{{ t('No Booking in Progress') }}</h2>
                <p>
                    {{
                        t(
                            'Choose a boat to start your booking. It only takes a minute.',
                        )
                    }}
                </p>
                <Link :href="bookingCreate()" class="btn-gold">
                    {{ t('Discover Our Boats') }}
                    <i class="icon-arrow-right" aria-hidden="true"></i>
                </Link>
            </div>

            <div v-else class="flow-layout">
                <div class="flow-main">
                    <section class="flow-card review-card">
                        <span class="step-label">{{
                            t('Step 4 · Final Preview')
                        }}</span>
                        <h2 class="step-title">
                            {{ t('Please Review Your Booking') }}
                        </h2>
                        <p class="muted">
                            {{
                                t(
                                    'Check every detail before you confirm. You can still change anything.',
                                )
                            }}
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
                            <Link :href="bookingCreate.url()" class="link-btn">
                                <i class="icon-edit" aria-hidden="true"></i>
                                {{ t('Edit') }}
                            </Link>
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
                                                count: price?.guests ?? 0,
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
                                {{ t('Guest Details') }}
                            </h3>
                            <Link
                                :href="visitorInformation.url()"
                                class="link-btn"
                            >
                                <i class="icon-edit" aria-hidden="true"></i>
                                {{ t('Edit') }}
                            </Link>
                        </header>
                        <dl v-if="visitor" class="info-list">
                            <div class="info-row">
                                <dt>{{ t('Name') }}</dt>
                                <dd>
                                    {{ visitor.firstName }}
                                    {{ visitor.lastName }}
                                </dd>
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
                                    {{ visitor.street }}<br />
                                    {{ visitor.postalCity }}<br />
                                    {{ visitor.country }}
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>{{ t('How Did You Hear About Us?') }}</dt>
                                <dd>{{ visitor.referral }}</dd>
                            </div>
                            <div class="info-row">
                                <dt>{{ t('Special Requests') }}</dt>
                                <dd>
                                    <span v-if="visitor.requests">{{
                                        visitor.requests
                                    }}</span>
                                    <span v-else class="muted">{{
                                        t('None')
                                    }}</span>
                                </dd>
                            </div>
                            <div class="info-row">
                                <dt>{{ t('Newsletter') }}</dt>
                                <dd>
                                    {{
                                        visitor.newsletter
                                            ? t(
                                                  'Yes, send me new experiences (double opt-in)',
                                              )
                                            : t('No')
                                    }}
                                </dd>
                            </div>
                        </dl>
                        <div v-else class="guest-missing">
                            <p>
                                Your contact details are missing. Please add
                                them before confirming.
                            </p>
                            <Link
                                :href="visitorInformation.url()"
                                class="btn-gold btn-sm"
                            >
                                Add your details
                            </Link>
                        </div>
                    </section>

                    <section class="flow-card review-card">
                        <header class="review-head">
                            <h3>
                                <i
                                    class="icon-cloud-sun"
                                    aria-hidden="true"
                                ></i>
                                {{ t('Weather & Cancellation') }}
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

                <aside class="flow-aside" :aria-label="t('Price Overview')">
                    <div class="summary-card flow-card">
                        <div class="summary-card__body">
                            <h2 class="summary-card__title">
                                {{ t('Price Overview') }}
                            </h2>
                            <dl class="sum-list">
                                <div class="sum-row">
                                    <dt>{{ t('Date') }}</dt>
                                    <dd>
                                        {{ formatBookingDate(draft.date) }}
                                    </dd>
                                </div>
                                <div class="sum-row">
                                    <dt>{{ t('Guests') }}</dt>
                                    <dd>{{ guestText(draft, boat) }}</dd>
                                </div>
                                <div class="sum-row">
                                    <dt>{{ t('Time') }}</dt>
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
                                    <dt>{{ t('Total Price') }}</dt>
                                    <dd>{{ formatMoney(price.total) }}</dd>
                                </div>
                                <div class="sum-row">
                                    <dt>
                                        {{
                                            t('Online Deposit ({label})', {
                                                label: price.depositLabel,
                                            })
                                        }}
                                    </dt>
                                    <dd>
                                        {{ formatMoney(price.deposit) }}
                                    </dd>
                                </div>
                                <div class="sum-row">
                                    <dt>
                                        {{ t('Pay on Board (Cash or Card)') }}
                                    </dt>
                                    <dd>
                                        {{ formatMoney(price.onBoard) }}
                                    </dd>
                                </div>
                            </dl>
                            <div v-if="price" class="sum-today">
                                <span>{{ t('Due Today') }}</span>
                                <strong>{{
                                    formatMoney(price.deposit)
                                }}</strong>
                            </div>
                            <button
                                type="button"
                                class="btn-gold btn-block btn-lg"
                                :disabled="form.processing || !visitor"
                                @click="confirmBooking"
                            >
                                {{ t('Confirm Booking') }}
                            </button>
                            <p v-if="confirmError" class="legal field-error">
                                {{ confirmError }}
                            </p>
                            <div class="form-check mt-3">
                                <input
                                    id="accept_terms"
                                    v-model="form.accept_terms"
                                    class="form-check-input"
                                    type="checkbox"
                                    name="accept_terms"
                                />
                                <label
                                    class="form-check-label"
                                    for="accept_terms"
                                >
                                    {{ t('I accept the') }}
                                    <Link
                                        :href="terms()"
                                        class="link-btn"
                                        @click.stop
                                        >{{ t('Terms and Conditions') }}</Link
                                    >
                                    {{ t('and our') }}
                                    <Link
                                        :href="privacy()"
                                        class="link-btn"
                                        @click.stop
                                        >{{ t('Privacy Policy') }}</Link
                                    >.
                                </label>
                            </div>
                            <p
                                v-if="form.errors.accept_terms"
                                class="legal field-error"
                            >
                                {{ form.errors.accept_terms }}
                            </p>
                            <div class="form-check mt-3">
                                <input
                                    id="accept_withdrawal"
                                    v-model="form.accept_withdrawal"
                                    class="form-check-input"
                                    type="checkbox"
                                    name="accept_withdrawal"
                                />
                                <label
                                    class="form-check-label"
                                    for="accept_withdrawal"
                                >
                                    {{
                                        t(
                                            'I acknowledge that leisure services with a fixed date have no 14-day withdrawal right and agree that booking and intermediary services start immediately.',
                                        )
                                    }}
                                </label>
                            </div>
                            <p
                                v-if="form.errors.accept_withdrawal"
                                class="legal field-error"
                            >
                                {{ form.errors.accept_withdrawal }}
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

.field-error {
    color: #b42318;
}

.guest-missing {
    padding: 8px 0 4px;

    p {
        margin: 0 0 14px;
        color: $muted;
    }
}
</style>
