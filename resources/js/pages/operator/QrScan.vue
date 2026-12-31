<script setup lang="ts">
import { Head, Link, router, useHttp } from '@inertiajs/vue3';
import { BAlert, BCard, BCardBody } from 'bootstrap-vue-next';
import { Html5QrcodeScanner } from 'html5-qrcode';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import {
    find as findAction,
    show as showAction,
} from '@/actions/App/Modules/Provider/Http/Controllers/OperatorPortalController';
import { useTranslations } from '@/composables/useTranslations';
import { dashboard } from '@/routes';
import type {
    OperatorPortalBooking,
    OperatorQrScanPageProps,
} from '@/types/operator';

const props = defineProps<OperatorQrScanPageProps>();

const { t } = useTranslations();

const errorMessage = ref(props.lookupError ?? '');
const scannerReady = ref(false);

let scanner: Html5QrcodeScanner | null = null;
let lastScanned = '';

const findHttp = useHttp<
    { booking_reference: string },
    { booking: OperatorPortalBooking }
>({
    booking_reference: '',
});

/**
 * Read a booking_reference validation message, falling back when none is present.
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
 * Start the camera QR scanner.
 */
const startScanner = (): void => {
    if (scanner) {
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
 * Find a booking from a scanned QR payload and open the details page.
 */
const findBooking = async (raw: string): Promise<void> => {
    errorMessage.value = '';
    findHttp.clearErrors();
    findHttp.booking_reference = raw;

    await stopScanner();

    try {
        const response = await findHttp.post(findAction.url(props.scanKey));

        if (!response?.booking) {
            errorMessage.value = fieldErrorMessage(
                findHttp.errors.booking_reference,
                t('Unable to verify this booking.'),
            );
            lastScanned = '';
            startScanner();

            return;
        }

        router.visit(
            showAction.url({
                scanKey: props.scanKey,
                bookingReference: raw
                    .trim()
                    .replaceAll('+', '-')
                    .replaceAll('/', '_')
                    .replace(/=+$/, ''),
            }),
        );
    } catch {
        errorMessage.value = fieldErrorMessage(
            findHttp.errors.booking_reference,
            t('Unable to verify this booking.'),
        );
        lastScanned = '';
        startScanner();
    }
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

        <BCard no-body class="border-0 shadow-sm rounded-4">
            <BCardBody class="p-4">
                <div id="qr-reader" class="rounded-3 overflow-hidden" />
                <p v-if="!scannerReady" class="text-muted mb-0">
                    {{ t('Starting camera...') }}
                </p>
            </BCardBody>
        </BCard>
    </div>
</template>
