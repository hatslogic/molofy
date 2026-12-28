<script setup lang="ts">
import { Head, Link, router, useHttp, usePage } from '@inertiajs/vue3';
import {
    BAlert,
    BButton,
    BCard,
    BCardBody,
    BFormInput,
} from 'bootstrap-vue-next';
import { ref, watch } from 'vue';
import { allowIn as allowInAction } from '@/actions/App/Modules/Provider/Http/Controllers/OperatorPortalController';
import { useTranslations } from '@/composables/useTranslations';
import { showToast } from '@/lib/flashToast';
import { qr } from '@/routes/operator';
import type {
    OperatorBookingPageProps,
    OperatorPortalBooking,
} from '@/types/operator';

const props = defineProps<OperatorBookingPageProps>();

const page = usePage();

const { t } = useTranslations();

const booking = ref<OperatorPortalBooking>(props.booking);
const errorMessage = ref('');
const quantities = ref<Record<number, number>>({});

const allowInHttp = useHttp<
    {
        booking_reference: string;
        items: Array<{ id: number; quantity: number }>;
    },
    { message: string; booking: OperatorPortalBooking }
>({
    booking_reference: '',
    items: [],
});

/**
 * Read a validation message, falling back when none is present.
 */
const fieldErrorMessage = (
    fieldError: string | string[] | undefined,
    fallback: string,
): string => {
    if (Array.isArray(fieldError)) {
        return fieldError[0] ?? fallback;
    }

    return fieldError || fallback;
};

/**
 * Autofill each category from the boarded or remaining booked quantity.
 */
const fillQuantities = (nextBooking: OperatorPortalBooking): void => {
    quantities.value = Object.fromEntries(
        nextBooking.items.map((item) => [
            item.id,
            item.checked_in_quantity ?? item.quantity,
        ]),
    );
};

/**
 * Allow the verified booking's guests in, then return to the scanner.
 */
const allowIn = async (): Promise<void> => {
    errorMessage.value = '';
    allowInHttp.clearErrors();
    allowInHttp.booking_reference =
        page.url.split(/[?#]/)[0].split('/').pop() ?? '';
    allowInHttp.items = booking.value.items.map((item) => ({
        id: item.id,
        quantity: quantities.value[item.id] ?? item.quantity,
    }));

    try {
        const response = await allowInHttp.post(
            allowInAction.url(props.scanKey),
        );

        if (!response?.booking) {
            errorMessage.value = fieldErrorMessage(
                allowInHttp.errors.booking_reference ??
                    allowInHttp.errors.items,
                t('Unable to allow these guests in.'),
            );

            return;
        }

        void showToast({
            type: 'success',
            message: response.message || t('Guests allowed in successfully.'),
        });
        router.visit(qr.url(props.scanKey));
    } catch {
        errorMessage.value = fieldErrorMessage(
            allowInHttp.errors.booking_reference ?? allowInHttp.errors.items,
            t('Unable to allow these guests in.'),
        );
    }
};

fillQuantities(props.booking);

watch(
    () => props.booking,
    (nextBooking) => {
        booking.value = nextBooking;
        fillQuantities(nextBooking);
    },
);
</script>

<template>
    <div>
        <Head :title="t('Booking Details')" />

        <div
            class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4"
        >
            <div>
                <h3 class="mb-1">{{ t('Booking Details') }}</h3>
                <p class="text-muted mb-0">
                    {{ booking.booking_reference }}
                </p>
            </div>
            <Link :href="qr.url(scanKey)" class="btn btn-light">
                {{ t('Scan Another Booking') }}
            </Link>
        </div>

        <BAlert v-if="errorMessage" show variant="danger" class="mb-3">
            {{ errorMessage }}
        </BAlert>

        <BCard no-body class="border-0 shadow-sm rounded-4">
            <BCardBody class="p-4">
                <dl class="row mb-0">
                    <dt class="col-sm-4">{{ t('Booking Reference') }}</dt>
                    <dd class="col-sm-8 fw-semibold">
                        {{ booking.booking_reference }}
                    </dd>

                    <dt class="col-sm-4">{{ t('Experience') }}</dt>
                    <dd class="col-sm-8">
                        {{ booking.experience.title }}
                    </dd>

                    <dt class="col-sm-4">{{ t('Boat') }}</dt>
                    <dd class="col-sm-8">
                        {{ booking.experience.boat_name }}
                    </dd>

                    <dt class="col-sm-4">{{ t('Departure') }}</dt>
                    <dd class="col-sm-8">
                        {{ booking.experience.departure_date }}
                        {{ booking.experience.departure_time }}
                        –
                        {{ booking.experience.return_time }}
                    </dd>

                    <dt class="col-sm-4">{{ t('Lead Guest') }}</dt>
                    <dd class="col-sm-8">
                        {{ booking.guest.first_name }}
                        {{ booking.guest.last_name }}
                    </dd>

                    <dt class="col-sm-4">{{ t('Email') }}</dt>
                    <dd class="col-sm-8">
                        {{ booking.guest.email || '—' }}
                    </dd>

                    <dt class="col-sm-4">{{ t('Mobile') }}</dt>
                    <dd class="col-sm-8">
                        {{ booking.guest.mobile_number || '—' }}
                    </dd>

                    <dt class="col-sm-4">{{ t('Guests') }}</dt>
                    <dd class="col-sm-8">{{ booking.guests }}</dd>
                </dl>

                <div v-if="booking.items.length" class="mt-3">
                    <div
                        v-for="item in booking.items"
                        :key="item.id"
                        class="mb-3"
                    >
                        <label
                            :for="`check-in-item-${item.id}`"
                            class="form-label"
                        >
                            {{ item.name }}
                        </label>
                        <BFormInput
                            :id="`check-in-item-${item.id}`"
                            v-model.number="quantities[item.id]"
                            type="number"
                            min="0"
                            :max="item.quantity"
                            :disabled="Boolean(booking.checked_in_at)"
                        />
                    </div>
                </div>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <BButton
                        v-if="!booking.checked_in_at"
                        variant="primary"
                        :disabled="allowInHttp.processing"
                        @click="allowIn"
                    >
                        {{ t('Allow Entry') }}
                    </BButton>
                    <span
                        v-else
                        class="badge bg-success-subtle text-success align-self-center"
                    >
                        {{ t('Already Allowed In') }}
                    </span>
                    <Link :href="qr.url(scanKey)" class="btn btn-light">
                        {{ t('Scan Another Booking') }}
                    </Link>
                </div>
            </BCardBody>
        </BCard>
    </div>
</template>
