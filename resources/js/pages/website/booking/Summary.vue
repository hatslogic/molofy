<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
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
        <Head :title="t('Booking Summary')" />

        <BookingFlowHero
            :title="t('Final Preview')"
            :back-href="visitorInformation.url(boatQuery)"
            :back-label="t('Back to Your Details')"
            :current-step="3"
            :boat-slug="boat?.slug"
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
                            <Link
                                :href="bookingCreate.url(boatQuery)"
                                class="link-btn"
                            >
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
                                :href="visitorInformation.url(boatQuery)"
                                class="link-btn"
                            >
                                <i class="icon-edit" aria-hidden="true"></i>
                                {{ t('Edit') }}
                            </Link>
                        </header>
                        <dl class="info-list">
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
                            <Link
                                :href="confirmationHref"
                                class="btn-gold btn-block btn-lg"
                            >
                                {{ t('Confirm Booking') }}
                            </Link>
                            <p class="legal">
                                {{ t('By booking you accept our') }}
                                <Link :href="terms()" class="link-btn">{{
                                    t('Terms and Conditions')
                                }}</Link>
                                {{ t('and our') }}
                                <Link :href="privacy()" class="link-btn">{{
                                    t('Privacy Policy')
                                }}</Link
                                >.
                            </p>
                            <p class="legal">
                                {{
                                    t(
                                        'Leisure services with a fixed date have no 14-day withdrawal right. By continuing you agree that booking and intermediary services start immediately.',
                                    )
                                }}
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
