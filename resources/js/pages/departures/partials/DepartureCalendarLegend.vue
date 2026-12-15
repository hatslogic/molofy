<script setup lang="ts">
import { useTranslations } from '@/composables/useTranslations';
import { departureStatusMeta, departureStatuses } from '@/lib/departureStatus';

const { t } = useTranslations();
</script>

<template>
    <ul class="list-unstyled d-flex flex-wrap gap-3 fs-xs text-muted mb-3">
        <li
            v-for="status in departureStatuses"
            :key="status"
            class="d-flex align-items-center gap-1"
        >
            <span
                class="d-inline-block rounded-circle"
                :class="`bg-${departureStatusMeta[status].variant}`"
                style="width: 8px; height: 8px"
            ></span>
            {{ t(departureStatusMeta[status].label) }}
        </li>
    </ul>
</template>
