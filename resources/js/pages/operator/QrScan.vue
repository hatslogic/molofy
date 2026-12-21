<script setup lang="ts">
import { Head, Link, useHttp } from '@inertiajs/vue3';
import {
    BAlert,
    BButton,
    BCard,
    BCardBody,
    BCol,
    BRow,
} from 'bootstrap-vue-next';
import { Html5QrcodeScanner } from 'html5-qrcode';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import {
    allowIn as allowInAction,
    find as findAction,
} from '@/actions/App/Modules/Provider/Http/Controllers/OperatorPortalController';
import { useTranslations } from '@/composables/useTranslations';
import { showToast } from '@/lib/flashToast';
import { dashboard } from '@/routes';
import type {
    OperatorPortalBooking,
    OperatorQrScanPageProps,
} from '@/types/operator';

const props = defineProps<OperatorQrScanPageProps>();

const { t } = useTranslations();

const booking = ref<OperatorPortalBooking | null>(null);
const errorMessage = ref('');
const scannerReady = ref(false);

let scanner: Html5QrcodeScanner | null = null;
let lastScanned = '';

const findHttp = useHttp<
    { booking_reference: string },
    { booking: OperatorPortalBooking }
>({
    booking_reference: '',
});

const allowInHttp = useHttp<
    { booking_reference: string },
    { message: string; booking: OperatorPortalBooking }
>({
    booking_reference: '',
});

/**
 * Stop and dispose the QR scanner instance.
 */
const stopScanner = async (): Promise<void> => {
    if (!scanner) {
        return;
    }

    try {
        await scanner.clear();
    } catch {
        // Scanner may already be cleared.
    }

    scanner = null;
};

/**
 * Start the camera QR scanner when no booking is currently shown.
 */
const startScanner = (): void => {
    if (scanner || booking.value) {
        return;
    }

    scanner = new Html5QrcodeScanner(
        'qr-reader',
        {
            fps: 10,
            qrbox: { width: 250, height: 250 },
            rememberLastUsedCamera: true,
        },
        false,
    );

    scanner.render(
        (decodedText) => {
            if (decodedText === lastScanned || findHttp.processing) {
                return;
            }

            lastScanned = decodedText;
            void findBooking(decodedText);
        },
        () => {},
    );

    scannerReady.value = true;
};

/**
 * Find a booking from a scanned QR payload or typed reference.
 */
const findBooking = async (raw: string): Promise<void> => {
    errorMessage.value = '';
    findHttp.clearErrors();
    findHttp.booking_reference = raw;

    await stopScanner();

    try {
        const response = await findHttp.post(findAction.url(props.scanKey));

        if (!response?.booking) {
            errorMessage.value = t('Unable to verify this booking.');
            lastScanned = '';
            startScanner();

            return;
        }

        booking.value = response.booking;
    } catch {
        const fieldError = findHttp.errors.booking_reference;
        errorMessage.value = Array.isArray(fieldError)
            ? (fieldError[0] ?? t('Unable to verify this booking.'))
            : fieldError || t('Unable to verify this booking.');
        lastScanned = '';
        startScanner();
    }
};

/**
 * Allow the verified booking's guests into the departure.
 */
const allowIn = async (): Promise<void> => {
    if (!booking.value) {
        return;
    }

    errorMessage.value = '';
    allowInHttp.clearErrors();
    allowInHttp.booking_reference = booking.value.booking_reference;

    try {
        const response = await allowInHttp.post(
            allowInAction.url(props.scanKey),
        );

        if (!response?.booking) {
            errorMessage.value = t('Unable to allow these guests in.');

            return;
        }

        booking.value = response.booking;
        await showToast({
            type: 'success',
            message: response.message || t('Guests allowed in successfully.'),
        });
    } catch {
        const fieldError = allowInHttp.errors.booking_reference;
        errorMessage.value = Array.isArray(fieldError)
            ? (fieldError[0] ?? t('Unable to allow these guests in.'))
            : fieldError || t('Unable to allow these guests in.');
    }
};

/**
 * Reset the verified booking and resume scanning.
 */
const scanAnother = async (): Promise<void> => {
    booking.value = null;
    errorMessage.value = '';
    lastScanned = '';
    await stopScanner();
    startScanner();
};

onMounted(() => {
    startScanner();
});

onBeforeUnmount(() => {
    void stopScanner();
});
</script>

<template>
    <div>
        <Head :title="t('Read QR')" />

        <div
            class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4"
        >
            <div>
                <h3 class="mb-1">{{ t('Read QR') }}</h3>
                <p class="text-muted mb-0">
                    {{
                        t(
                            'Point the camera at a boarding pass QR code to verify the booking.',
                        )
                    }}
                </p>
            </div>
            <Link :href="dashboard.url()" class="btn btn-light">
                {{ t('Back to Dashboard') }}
            </Link>
        </div>

        <BAlert v-if="errorMessage" show variant="danger" class="mb-3">
            {{ errorMessage }}
        </BAlert>

        <BRow class="g-4">
            <BCol cols="12" lg="6">
                <BCard no-body class="border-0 shadow-sm rounded-4">
                    <BCardBody class="p-4">
                        <div
                            v-show="!booking"
                            id="qr-reader"
                            class="rounded-3 overflow-hidden"
                        />
                        <p
                            v-if="!booking && !scannerReady"
                            class="text-muted mb-0"
                        >
                            {{ t('Starting camera...') }}
                        </p>
                        <div v-if="booking" class="text-center py-4">
                            <p class="mb-3">
                                {{
                                    t(
                                        'Booking verified. Allow entry or scan another.',
                                    )
                                }}
                            </p>
                            <BButton variant="light" @click="scanAnother">
                                {{ t('Scan Another Booking') }}
                            </BButton>
                        </div>
                    </BCardBody>
                </BCard>
            </BCol>

            <BCol cols="12" lg="6">
                <BCard
                    v-if="booking"
                    no-body
                    class="border-0 shadow-sm rounded-4"
                >
                    <BCardBody class="p-4">
                        <h4 class="mb-3">{{ t('Booking Details') }}</h4>

                        <dl class="row mb-0">
                            <dt class="col-sm-4">
                                {{ t('Booking Reference') }}
                            </dt>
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

                        <ul
                            v-if="booking.items.length"
                            class="list-unstyled mt-3 mb-0"
                        >
                            <li
                                v-for="(item, index) in booking.items"
                                :key="`${item.name}-${index}`"
                            >
                                {{ item.quantity }} × {{ item.name }}
                            </li>
                        </ul>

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
                        </div>
                    </BCardBody>
                </BCard>

                <BCard v-else no-body class="border-0 shadow-sm rounded-4">
                    <BCardBody class="p-4 text-muted">
                        {{
                            t(
                                'Verified booking details will appear here after a successful scan.',
                            )
                        }}
                    </BCardBody>
                </BCard>
            </BCol>
        </BRow>
    </div>
</template>
