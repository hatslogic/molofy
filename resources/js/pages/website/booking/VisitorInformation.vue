<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import BookingController from '@/actions/App/Modules/Website/Http/Controllers/BookingController';
import { create as bookingCreate } from '@/routes/booking';
import type { WebsiteBookingPageProps } from '@/types';
import BookingFlowHero from '@/website/components/BookingFlowHero.vue';
import BookingSummaryCard from '@/website/components/BookingSummaryCard.vue';
import { countryOptions, referralOptions } from '@/website/data/booking';
import {
    consumeHistoryRestore,
    useBookingDraft,
} from '@/website/stores/bookingDraft';
import { guestText } from '@/website/utils/bookingPrice';
import { draftFromProps } from '@/website/utils/bookingDraftQuery';

type CaptchaApi = {
    render: (
        el: HTMLElement,
        options: { sitekey: string; callback: (token: string) => void },
    ) => string;
    remove: (id: string) => void;
};

declare global {
    interface Window {
        turnstile?: CaptchaApi;
    }
}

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
    quote: null,
    captchaKey: null,
});

const boat = computed(() => props.experience ?? undefined);
const draft = computed(() => draftFromProps(props));
const createHref = bookingCreate.url();

const bookingDraft = useBookingDraft();
const currentBoatSlug = computed(
    () => props.boat ?? props.experience?.slug ?? null,
);

const preservedFromHistory = consumeHistoryRestore();

bookingDraft.syncSelection({
    boatSlug: currentBoatSlug.value,
    date: props.date,
    adults: props.adults,
    children: props.children,
    preserveStored: preservedFromHistory,
});
bookingDraft.syncVisitor(
    currentBoatSlug.value,
    props.visitor,
    preservedFromHistory,
);

const guestCountLabel = computed(() =>
    t('{guests} ({total} in total)', {
        guests: guestText(draft.value, boat.value),
        total: draft.value.adults + draft.value.children,
    }),
);

const form = useForm({
    boat: props.boat ?? '',
    date: draft.value.date ?? '',
    adults: draft.value.adults,
    children: draft.value.children,
    firstName: bookingDraft.visitor.firstName,
    lastName: bookingDraft.visitor.lastName,
    email: bookingDraft.visitor.email,
    phone: bookingDraft.visitor.phone,
    street: bookingDraft.visitor.street,
    postalCity: bookingDraft.visitor.postalCity,
    country: bookingDraft.visitor.country,
    referral: bookingDraft.visitor.referral,
    requests: bookingDraft.visitor.requests,
    newsletter: bookingDraft.visitor.newsletter,
    captcha: '',
});

const captchaBox = ref<HTMLElement | null>(null);
let captchaId: string | null = null;

/**
 * Load the captcha script.
 */
const loadCaptcha = (): Promise<CaptchaApi> => {
    if (window.turnstile) {
        return Promise.resolve(window.turnstile);
    }

    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src =
            'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.onload = () =>
            window.turnstile
                ? resolve(window.turnstile)
                : reject(new Error('Captcha failed to load'));
        script.onerror = () => reject(new Error('Captcha failed to load'));
        document.head.appendChild(script);
    });
};

onMounted(async () => {
    if (!props.captchaKey || !captchaBox.value) {
        return;
    }

    const captcha = await loadCaptcha();
    captchaId = captcha.render(captchaBox.value, {
        sitekey: props.captchaKey,
        callback: (token: string) => {
            form.captcha = token;
        },
    });
});

onBeforeUnmount(() => {
    if (captchaId && window.turnstile) {
        window.turnstile.remove(captchaId);
    }
});

watch(
    () => ({
        firstName: form.firstName,
        lastName: form.lastName,
        email: form.email,
        phone: form.phone,
        street: form.street,
        postalCity: form.postalCity,
        country: form.country,
        referral: form.referral,
        requests: form.requests,
        newsletter: form.newsletter,
    }),
    (visitor) => {
        bookingDraft.setVisitor(currentBoatSlug.value, visitor);
    },
);

const errorCount = computed(() => Object.keys(form.errors).length);

const bookingErrors = computed(() =>
    (['boat', 'date', 'adults', 'children'] as const)
        .map((key) => form.errors[key])
        .filter((message): message is string => Boolean(message)),
);

const formAlertSummary = computed(() => {
    const count = errorCount.value;

    if (count === 0) {
        return null;
    }

    return count === 1
        ? 'Please correct the 1 highlighted field below.'
        : `Please correct the ${count} highlighted fields below.`;
});

/**
 * Shared error / success classes for validated fields.
 */
const inputState = (hasError: boolean): Record<string, boolean> => ({
    'input--error': hasError,
    'input--ok': errorCount.value > 0 && !hasError,
});

/**
 * Submit visitor details for the current draft booking.
 */
const submit = (): void => {
    if (!props.boat || !draft.value.date) {
        form.setError(
            'boat',
            'Please choose a boat, date and guests before continuing.',
        );
        return;
    }

    form.boat = props.boat;
    form.date = draft.value.date;
    form.adults = draft.value.adults;
    form.children = draft.value.children;
    form.firstName = form.firstName.trim();
    form.lastName = form.lastName.trim();
    form.email = form.email.trim();
    form.phone = form.phone.trim();
    form.street = form.street.trim();
    form.postalCity = form.postalCity.trim();
    form.requests = form.requests.trim();

    bookingDraft.setVisitor(currentBoatSlug.value, {
        firstName: form.firstName,
        lastName: form.lastName,
        email: form.email,
        phone: form.phone,
        street: form.street,
        postalCity: form.postalCity,
        country: form.country,
        referral: form.referral,
        requests: form.requests,
        newsletter: form.newsletter,
    });

    form.post(BookingController.storeVisitor.url(), {
        preserveScroll: true,
    });
};
</script>

<template>
    <div class="flow-page">
        <Head :title="t('Your Details')" />

        <BookingFlowHero
            :title="t('Your Details')"
            :back-href="createHref"
            :back-label="t('Back to Date & Guests')"
            :current-step="2"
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
                    <form
                        class="flow-card step-card"
                        aria-labelledby="visitorTitle"
                        novalidate
                        @submit.prevent="submit"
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

                        <div
                            v-if="formAlertSummary"
                            class="form-alert"
                            role="alert"
                        >
                            <p>
                                <i class="icon-info" aria-hidden="true"></i>
                                {{ formAlertSummary }}
                            </p>
                        </div>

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
                                    v-model="form.firstName"
                                    class="input"
                                    :class="
                                        inputState(
                                            Boolean(form.errors.firstName),
                                        )
                                    "
                                    type="text"
                                    name="firstName"
                                    autocomplete="given-name"
                                    placeholder="Alex"
                                    :aria-invalid="
                                        Boolean(form.errors.firstName)
                                    "
                                />
                                <p
                                    v-if="form.errors.firstName"
                                    class="field-error"
                                >
                                    {{ form.errors.firstName }}
                                </p>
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
                                    v-model="form.lastName"
                                    class="input"
                                    :class="
                                        inputState(
                                            Boolean(form.errors.lastName),
                                        )
                                    "
                                    type="text"
                                    name="lastName"
                                    autocomplete="family-name"
                                    placeholder="Example"
                                    :aria-invalid="
                                        Boolean(form.errors.lastName)
                                    "
                                />
                                <p
                                    v-if="form.errors.lastName"
                                    class="field-error"
                                >
                                    {{ form.errors.lastName }}
                                </p>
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
                                    v-model="form.email"
                                    class="input"
                                    :class="
                                        inputState(Boolean(form.errors.email))
                                    "
                                    type="email"
                                    name="email"
                                    autocomplete="email"
                                    placeholder="alex@example.com"
                                    :aria-invalid="Boolean(form.errors.email)"
                                />
                                <p v-if="form.errors.email" class="field-error">
                                    {{ form.errors.email }}
                                </p>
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
                                    v-model="form.phone"
                                    class="input"
                                    :class="
                                        inputState(Boolean(form.errors.phone))
                                    "
                                    type="tel"
                                    name="phone"
                                    autocomplete="tel"
                                    placeholder="+49 170 1234567"
                                    :aria-invalid="Boolean(form.errors.phone)"
                                />
                                <p v-if="form.errors.phone" class="field-error">
                                    {{ form.errors.phone }}
                                </p>
                            </div>

                            <div class="field field--full">
                                <label for="visitorCount">{{
                                    t('Number of Guests')
                                }}</label>
                                <div class="input-addon">
                                    <input
                                        id="visitorCount"
                                        class="input"
                                        :class="
                                            inputState(bookingErrors.length > 0)
                                        "
                                        type="text"
                                        :value="guestCountLabel"
                                        readonly
                                        aria-describedby="visitorCountHint"
                                        :aria-invalid="bookingErrors.length > 0"
                                    />
                                    <Link :href="createHref" class="link-btn">{{
                                        t('Change')
                                    }}</Link>
                                </div>
                                <p
                                    v-for="(message, index) in bookingErrors"
                                    :key="`booking-${index}`"
                                    class="field-error"
                                >
                                    {{ message }}
                                </p>
                                <p
                                    v-if="!bookingErrors.length"
                                    class="field-hint"
                                    id="visitorCountHint"
                                >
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
                                    v-model="form.referral"
                                    class="input"
                                    :class="
                                        inputState(
                                            Boolean(form.errors.referral),
                                        )
                                    "
                                    name="referral"
                                    :aria-invalid="
                                        Boolean(form.errors.referral)
                                    "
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
                                <p
                                    v-if="form.errors.referral"
                                    class="field-error"
                                >
                                    {{ form.errors.referral }}
                                </p>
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
                                    v-model="form.street"
                                    class="input"
                                    :class="
                                        inputState(Boolean(form.errors.street))
                                    "
                                    type="text"
                                    name="street"
                                    autocomplete="street-address"
                                    placeholder="Example Street 12"
                                    :aria-invalid="Boolean(form.errors.street)"
                                />
                                <p
                                    v-if="form.errors.street"
                                    class="field-error"
                                >
                                    {{ form.errors.street }}
                                </p>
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
                                    v-model="form.postalCity"
                                    class="input"
                                    :class="
                                        inputState(
                                            Boolean(form.errors.postalCity),
                                        )
                                    "
                                    type="text"
                                    name="postalCity"
                                    autocomplete="off"
                                    placeholder="80331 Munich"
                                    :aria-invalid="
                                        Boolean(form.errors.postalCity)
                                    "
                                />
                                <p
                                    v-if="form.errors.postalCity"
                                    class="field-error"
                                >
                                    {{ form.errors.postalCity }}
                                </p>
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
                                    v-model="form.country"
                                    class="input"
                                    :class="
                                        inputState(Boolean(form.errors.country))
                                    "
                                    name="country"
                                    autocomplete="country-name"
                                    :aria-invalid="Boolean(form.errors.country)"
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
                                <p
                                    v-if="form.errors.country"
                                    class="field-error"
                                >
                                    {{ form.errors.country }}
                                </p>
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
                                    v-model="form.requests"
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
                                <p
                                    v-if="form.errors.requests"
                                    class="field-error"
                                >
                                    {{ form.errors.requests }}
                                </p>
                            </div>

                            <div v-if="captchaKey" class="field field--full">
                                <div ref="captchaBox"></div>
                                <p
                                    v-if="form.errors.captcha"
                                    class="field-error"
                                >
                                    {{ form.errors.captcha }}
                                </p>
                            </div>

                            <div class="field field--full">
                                <div class="form-check">
                                    <input
                                        id="newsletter"
                                        v-model="form.newsletter"
                                        class="form-check-input"
                                        type="checkbox"
                                        name="newsletter"
                                    />
                                    <label
                                        class="form-check-label"
                                        for="newsletter"
                                    >
                                        {{
                                            t(
                                                'Receive new experiences and seasonal tips from MOLOFY by email (double opt-in, unsubscribe anytime).',
                                            )
                                        }}
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="flow-actions flow-actions--form">
                            <Link :href="createHref" class="btn-ghost">
                                <i
                                    class="icon-arrow-left"
                                    aria-hidden="true"
                                ></i>
                                {{ t('Date & Guests') }}
                            </Link>
                            <button
                                type="submit"
                                class="btn-gold btn-lg"
                                :disabled="form.processing"
                            >
                                {{ t('Continue to Booking Summary') }}
                                <i
                                    class="icon-arrow-right"
                                    aria-hidden="true"
                                ></i>
                            </button>
                        </div>
                    </form>
                </div>

                <aside class="flow-aside" :aria-label="t('Booking Overview')">
                    <BookingSummaryCard
                        :boat="boat"
                        :draft="draft"
                        :quote="props.quote"
                        :edit-href="createHref"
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

    > label {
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

    &--error {
        border-color: #b42318;

        &:focus {
            border-color: #b42318;
            box-shadow: 0 0 0 4px rgba(#b42318, 0.16);
        }
    }

    &--ok {
        border-color: #1f7a4d;

        &:focus {
            border-color: #1f7a4d;
            box-shadow: 0 0 0 4px rgba(#1f7a4d, 0.16);
        }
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

.field-error {
    margin: 6px 0 0;
    font-size: 12px;
    color: #b42318;
}

.form-alert {
    margin: 0 0 20px;
    padding: 14px 16px;
    border: 1px solid #f3c1bd;
    border-radius: $radius-sm;
    background: #fff5f4;
    color: #b42318;
    font-size: $text-sm;

    p {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin: 0;
    }

    [class^='icon-'] {
        flex-shrink: 0;
        margin-top: 2px;
        font-size: 16px;
    }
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
</style>
