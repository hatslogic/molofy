<script setup lang="ts">
import { BCard, BCardBody, BCol, BRow } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type {
    BookingStatKey,
    BookingStatsEmits,
    BookingStatsProps,
} from '@/types/booking';

const props = defineProps<BookingStatsProps>();
const emit = defineEmits<BookingStatsEmits>();

const { t } = useTranslations();

const cards = computed(() => [
    {
        key: 'total' as const,
        label: t('Total Bookings'),
        icon: 'calendar-event-line',
        tone: 'warning',
        value: props.stats?.total,
    },
    {
        key: 'confirmed' as const,
        label: t('Confirmed'),
        icon: 'check-line',
        tone: 'success',
        value: props.stats?.confirmed,
    },
    {
        key: 'cancelled' as const,
        label: t('Cancelled'),
        icon: 'close-circle-line',
        tone: 'danger',
        value: props.stats?.cancelled,
    },
    {
        key: 'checked_in' as const,
        label: t('Checked In'),
        icon: 'qr-scan-2-line',
        tone: 'success',
        value: props.stats?.checked_in,
    },
    {
        key: 'unresolved' as const,
        label: t('Unresolved Payments'),
        icon: 'error-warning-line',
        tone: 'danger',
        value: props.stats?.unresolved,
    },
]);

/**
 * Emit the selected stats card key.
 */
const onSelect = (key: BookingStatKey): void => {
    emit('select', key);
};

/**
 * Activate a stats card from the keyboard.
 */
const onCardKeydown = (event: KeyboardEvent, key: BookingStatKey): void => {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        onSelect(key);
    }
};
</script>

<template>
    <BRow class="g-3 mb-3">
        <BCol v-for="card in cards" :key="card.key" sm="6" :lg="true">
            <BCard
                no-body
                class="h-100 mb-0 cursor-pointer"
                :class="
                    activeKey === card.key
                        ? `border-${card.tone} bg-${card.tone}-subtle`
                        : ''
                "
                role="button"
                tabindex="0"
                :aria-pressed="activeKey === card.key"
                :aria-label="card.label"
                @click="onSelect(card.key)"
                @keydown="onCardKeydown($event, card.key)"
            >
                <BCardBody class="d-flex align-items-center gap-3">
                    <span
                        class="avatar-title rounded-circle flex-shrink-0"
                        :class="`bg-${card.tone}-subtle text-${card.tone}`"
                        style="width: 2.5rem; height: 2.5rem"
                    >
                        <Icon :icon="card.icon" class="fs-lg" />
                    </span>
                    <div>
                        <div class="text-muted fs-sm">{{ card.label }}</div>
                        <div class="fs-xl fw-bold" :class="`text-${card.tone}`">
                            {{ card.value ?? '—' }}
                        </div>
                    </div>
                </BCardBody>
            </BCard>
        </BCol>
    </BRow>
</template>
