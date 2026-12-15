<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { confirmation, summary } from '@/routes/booking';
import { getBoatDetail } from '@/website/data/boats';
import { firstAvailableDate, toISODate } from '@/website/utils/availability';
import { generateBookingReference } from '@/website/utils/boardingQr';

const props = withDefaults(
    defineProps<{
        boat?: string | null;
    }>(),
    {
        boat: null,
    },
);

const boat = computed(() =>
    props.boat ? getBoatDetail(props.boat) : undefined,
);

const boatQuery = computed(() => {
    const reference = boat.value
        ? generateBookingReference(
              toISODate(firstAvailableDate(boat.value.id, boat.value.capacity)),
          )
        : generateBookingReference(toISODate(new Date()));

    return {
        query: {
            ...(boat.value ? { boat: boat.value.slug } : {}),
            ref: reference,
        },
    };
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
            <Link
                :href="
                    summary.url(
                        boat ? { query: { boat: boat.slug } } : undefined,
                    )
                "
                class="btn-outline btn-sm"
            >
                Back
            </Link>
            <Link :href="confirmation.url(boatQuery)" class="btn-gold btn-sm">
                Complete booking
                <i class="icon-arrow-right" aria-hidden="true"></i>
            </Link>
        </div>
    </div>
</template>
