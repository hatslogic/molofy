<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import {
    create as bookingCreate,
    summary as bookingSummary,
} from '@/routes/booking';
import type { WebsiteBookingPageProps } from '@/types';
import BookingFlowHero from '@/website/components/BookingFlowHero.vue';
import BookingSummaryCard from '@/website/components/BookingSummaryCard.vue';
import { countryOptions, referralOptions } from '@/website/data/booking';
import { guestText } from '@/website/utils/bookingPrice';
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

const guestCountLabel = computed(() =>
    t('{guests} ({total} in total)', {
        guests: guestText(draft.value, boat.value),
        total: draft.value.adults + draft.value.children,
    }),
);

const newsletter = ref(false);
</script>

<template>
    <div class="flow-page">
        <Head :title="t('Your Details')" />

        <BookingFlowHero
            :title="t('Your Details')"
            :back-href="bookingCreate.url(boatQuery)"
            :back-label="t('Back to Date & Guests')"
            :current-step="2"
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
                    <form
                        class="flow-card step-card"
                        aria-labelledby="visitorTitle"
                        @submit.prevent
                    >
                        <span class="step-label">{{ t('Step 3') }}</span>
                        <h2 class="step-title" id="visitorTitle">
                            {{ t('Your Contact Details') }}
                        </h2>
                        <p class="step-intro">
                            {{
                                t(
                                    'We only use these details for your booking. Fields marked with * are required.',
                                )
                            }}
                        </p>

                        <div class="form-grid">
                            <div class="field">
                                <label for="firstName"
                                    >{{ t('First Name') }}
                                    <span class="req" aria-hidden="true"
                                        >*</span
                                    ></label
                                >
                                <input
                                    id="firstName"
                                    class="input"
                                    type="text"
                                    name="firstName"
                                    autocomplete="given-name"
                                    placeholder="Alex"
                                />
                            </div>
                            <div class="field">
                                <label for="lastName"
                                    >{{ t('Last Name') }}
                                    <span class="req" aria-hidden="true"
                                        >*</span
                                    ></label
                                >
                                <input
                                    id="lastName"
                                    class="input"
                                    type="text"
                                    name="lastName"
                                    autocomplete="family-name"
                                    placeholder="Example"
                                />
                            </div>
                            <div class="field">
                                <label for="email"
                                    >{{ t('Email') }}
                                    <span class="req" aria-hidden="true"
                                        >*</span
                                    ></label
                                >
                                <input
                                    id="email"
                                    class="input"
                                    type="email"
                                    name="email"
                                    autocomplete="email"
                                    placeholder="alex@example.com"
                                />
                            </div>
                            <div class="field">
                                <label for="phone"
                                    >{{ t('Phone') }}
                                    <span class="req" aria-hidden="true"
                                        >*</span
                                    ></label
                                >
                                <input
                                    id="phone"
                                    class="input"
                                    type="tel"
                                    name="phone"
                                    autocomplete="tel"
                                    placeholder="+49 170 1234567"
                                />
                            </div>

                            <div class="field field--full">
                                <label for="visitorCount">{{
                                    t('Number of Guests')
                                }}</label>
                                <div class="input-addon">
                                    <input
                                        id="visitorCount"
                                        class="input"
                                        type="text"
                                        :value="guestCountLabel"
                                        readonly
                                        aria-describedby="visitorCountHint"
                                    />
                                    <Link
                                        :href="bookingCreate.url(boatQuery)"
                                        class="link-btn"
                                        >{{ t('Change') }}</Link
                                    >
                                </div>
                                <p class="field-hint" id="visitorCountHint">
                                    {{
                                        t(
                                            'Taken from your booking. You can note children’s ages in special requests.',
                                        )
                                    }}
                                </p>
                            </div>

                            <div class="field field--full">
                                <label for="referral"
                                    >{{ t('How Did You Hear About Us?') }}
                                    <span class="req" aria-hidden="true"
                                        >*</span
                                    ></label
                                >
                                <select
                                    id="referral"
                                    class="input"
                                    name="referral"
                                >
                                    <option value="">
                                        {{ t('— Please Select —') }}
                                    </option>
                                    <option
                                        v-for="option in referralOptions"
                                        :key="option"
                                        :value="option"
                                    >
                                        {{ t(option) }}
                                    </option>
                                </select>
                            </div>

                            <div class="field field--full">
                                <label for="street"
                                    >{{ t('Street and Number') }}
                                    <span class="req" aria-hidden="true"
                                        >*</span
                                    ></label
                                >
                                <input
                                    id="street"
                                    class="input"
                                    type="text"
                                    name="street"
                                    autocomplete="street-address"
                                    placeholder="Example Street 12"
                                />
                            </div>
                            <div class="field">
                                <label for="postalCity"
                                    >{{ t('Postcode and City') }}
                                    <span class="req" aria-hidden="true"
                                        >*</span
                                    ></label
                                >
                                <input
                                    id="postalCity"
                                    class="input"
                                    type="text"
                                    name="postalCity"
                                    autocomplete="off"
                                    placeholder="80331 Munich"
                                />
                            </div>
                            <div class="field">
                                <label for="country"
                                    >{{ t('Country') }}
                                    <span class="req" aria-hidden="true"
                                        >*</span
                                    ></label
                                >
                                <select
                                    id="country"
                                    class="input"
                                    name="country"
                                    autocomplete="country-name"
                                >
                                    <option value="">
                                        {{ t('— Please Select —') }}
                                    </option>
                                    <option
                                        v-for="option in countryOptions"
                                        :key="option"
                                        :value="option"
                                    >
                                        {{ t(option) }}
                                    </option>
                                </select>
                            </div>

                            <div class="field field--full">
                                <label for="requests"
                                    >{{ t('Special Requests / Allergies') }}
                                    <span class="optional">{{
                                        t('(optional)')
                                    }}</span></label
                                >
                                <textarea
                                    id="requests"
                                    class="input"
                                    name="requests"
                                    rows="4"
                                    maxlength="500"
                                    :placeholder="
                                        t(
                                            'e.g. vegetarian lunch, nut allergy, children aged 4 and 7, birthday on board…',
                                        )
                                    "
                                ></textarea>
                            </div>

                            <div class="field field--full">
                                <label class="checkbox">
                                    <input
                                        v-model="newsletter"
                                        type="checkbox"
                                        name="newsletter"
                                    />
                                    <span
                                        class="checkbox__box"
                                        aria-hidden="true"
                                    >
                                        <i
                                            class="icon-check"
                                            aria-hidden="true"
                                        ></i>
                                    </span>
                                    <span>{{
                                        t(
                                            'Receive new experiences and seasonal tips from MOLOFY by email (double opt-in, unsubscribe anytime).',
                                        )
                                    }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="flow-actions flow-actions--form">
                            <Link
                                :href="bookingCreate.url(boatQuery)"
                                class="btn-ghost"
                            >
                                <i
                                    class="icon-arrow-left"
                                    aria-hidden="true"
                                ></i>
                                {{ t('Date & Guests') }}
                            </Link>
                            <Link
                                :href="bookingSummary.url(boatQuery)"
                                class="btn-gold btn-lg"
                            >
                                {{ t('Continue to Booking Summary') }}
                                <i
                                    class="icon-arrow-right"
                                    aria-hidden="true"
                                ></i>
                            </Link>
                        </div>
                    </form>
                </div>

                <aside class="flow-aside" :aria-label="t('Booking Overview')">
                    <BookingSummaryCard
                        :boat="boat"
                        :draft="draft"
                        :edit-href="bookingCreate.url(boatQuery)"
                    />
                </aside>
            </div>
        </div>
    </div>
</template>

<style lang="scss">
@use '../../../website/scss/variables' as *;

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px 18px;

    @media (max-width: $tablet-md) {
        grid-template-columns: 1fr;
    }
}

.field {
    display: flex;
    flex-direction: column;
    min-width: 0;

    &--full {
        grid-column: 1 / -1;
    }

    > label:not(.checkbox) {
        margin-bottom: 7px;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: $navy-700;
    }
}

.req {
    color: $gold-600;
}

.optional {
    text-transform: none;
    letter-spacing: 0;
    font-weight: 400;
    color: $muted;
}

.input {
    width: 100%;
    min-height: 50px;
    padding: 12px 16px;
    border: 1px solid $input-border;
    border-radius: $radius-sm;
    background: $white;
    color: $ink;
    font-size: $text-md;
    transition:
        border-color 0.2s,
        box-shadow 0.2s,
        background-color 0.2s;

    &::placeholder {
        color: $muted;
    }

    &:hover {
        border-color: $navy-700;
    }

    &:focus {
        outline: none;
        border-color: $gold;
        box-shadow: 0 0 0 4px rgba($gold, 0.18);
    }

    &[readonly] {
        background: $cream;
        color: $navy;
        font-weight: 500;
    }
}

textarea.input {
    min-height: 110px;
    resize: vertical;
}

select.input {
    appearance: none;
    padding-right: 44px;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%230c2340' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    background-size: 18px;
}

.field-hint {
    margin: 6px 0 0;
    font-size: 12px;
    color: $muted;
}

.input-addon {
    position: relative;

    .link-btn {
        position: absolute;
        right: 16px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 13px;
    }
}

.checkbox {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    font-size: $text-sm;
    cursor: pointer;

    input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
}

.checkbox__box {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 22px;
    height: 22px;
    margin-top: 1px;
    border: 1.5px solid $input-border;
    border-radius: 5px;
    background: $white;
    color: $white;
    transition:
        background-color 0.2s,
        border-color 0.2s;

    [class^='icon-'] {
        font-size: 12px;
        transform: scale(0);
        transition: transform 0.2s $ease;
    }
}

.checkbox input:checked + .checkbox__box {
    background: $navy;
    border-color: $navy;

    [class^='icon-'] {
        transform: scale(1);
    }
}

.checkbox input:focus-visible + .checkbox__box {
    outline: 2px solid $gold;
    outline-offset: 2px;
}
</style>
