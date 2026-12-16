<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { confirmation, summary } from '@/routes/booking';
import type { WebsiteBookingPageProps } from '@/types';
import { toISODate } from '@/website/utils/availability';
import { generateBookingReference } from '@/website/utils/boardingQr';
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

const confirmationQuery = computed(() => {
    const date = draft.value.date ?? toISODate(new Date());
    const reference = generateBookingReference(date);

    return bookingDraftUrlQuery(boat.value?.slug, draft.value, {
        ref: reference,
    });
});
</script>

<template>
    <div class="container py-4">
        <Head title="Checkout" />

        <h1>Checkout</h1>
        <p class="muted mt-2">
            Deposit payment will be wired here. Continue to view the
            confirmation shell.
        </p>

        <div class="d-flex gap-2 mt-3">
            <Link :href="summary.url(boatQuery)" class="btn-outline btn-sm">
                Back
            </Link>
            <Link
                :href="confirmation.url(confirmationQuery)"
                class="btn-gold btn-sm"
            >
                Complete booking
                <i class="icon-arrow-right" aria-hidden="true"></i>
            </Link>
        </div>
    </div>
</template>
