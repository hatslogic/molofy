<script setup lang="ts">
import type {
    DepartureBoatSelectorEmits,
    DepartureBoatSelectorProps,
} from '@/types/departures';

defineProps<DepartureBoatSelectorProps>();
const emit = defineEmits<DepartureBoatSelectorEmits>();
</script>

<template>
    <div class="row g-3 mb-3">
        <div v-for="boat in boats" :key="boat.id" class="col-12 col-md-4">
            <button
                type="button"
                class="departure-boat-card w-100 text-start border rounded-3 px-3 py-2"
                :class="{ 'is-active': boat.id === selectedBoatId }"
                :aria-pressed="boat.id === selectedBoatId"
                @click="emit('select', boat.id)"
            >
                <span class="d-block fw-semibold fs-sm">{{ boat.name }}</span>
                <span class="d-block fs-xs departure-boat-subtitle">
                    {{ boat.subtitle }}
                </span>
            </button>
        </div>
    </div>
</template>

<style scoped>
.departure-boat-card {
    background-color: var(--bs-body-bg);
    color: var(--bs-body-color);
    border-color: var(--bs-border-color);
    transition:
        background-color 0.15s ease,
        border-color 0.15s ease;
}

.departure-boat-card:hover {
    border-color: var(--departure-gold) !important;
}

.departure-boat-card .departure-boat-subtitle {
    color: var(--bs-secondary-color);
}

.departure-boat-card.is-active {
    background-color: var(--departure-navy);
    border-color: var(--departure-navy) !important;
    border-inline-start: 3px solid var(--departure-gold) !important;
    color: #fff;
}

.departure-boat-card.is-active .departure-boat-subtitle {
    color: rgba(255, 255, 255, 0.75);
}
</style>
