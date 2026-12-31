<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BButton, BModal } from 'bootstrap-vue-next';
import { computed, ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { show as departuresShow } from '@/routes/departures';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type {
    DepartureActionPanel,
    DepartureDayModalProps,
} from '@/types/departures';
import { departureStatusMeta } from '@/lib/departureStatus';
import DepartureActions from './DepartureActions.vue';

const props = defineProps<DepartureDayModalProps>();
const emit = defineEmits<{ close: [] }>();

const page = usePage();
const { t, locale } = useTranslations();

const panel = ref<DepartureActionPanel | null>(null);

const open = computed({
    get: () => props.departure !== null,
    set: (value: boolean) => {
        if (!value) {
            emit('close');
        }
    },
});

const canEdit = computed(() =>
    page.props.auth.permissions.includes('Departures Edit'),
);

const status = computed(() =>
    props.departure ? departureStatusMeta[props.departure.status] : null,
);

const stats = computed(() => {
    if (!props.departure) {
        return [];
    }

    return [
        { label: t('Assigned seats'), value: props.departure.seat_limit },
        { label: t('Sold seats'), value: props.departure.booked },
        { label: t('Remaining seats'), value: props.departure.remaining },
    ];
});

const dateLabel = computed(() => {
    if (!props.departure) {
        return '';
    }

    const [year, month, day] = props.departure.date.split('-').map(Number);

    return new Intl.DateTimeFormat(locale.value, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(year, month - 1, day));
});

watch(
    () => props.departure?.id,
    () => {
        panel.value = null;
    },
);

/**
 * Show the selected departure action form in the modal.
 */
function openPanel(next: DepartureActionPanel): void {
    panel.value = next;
}
</script>

<template>
    <BModal
        v-model="open"
        centered
        modal-class="departure-day-modal"
        :header-close-label="t('Close')"
        header-close-variant="light"
        header-close-class="departure-modal-close ms-auto"
    >
        <template #title>
            <div class="fw-semibold">{{ t('Departures') }}</div>
            <div v-if="departure" class="text-muted fs-base fw-normal">
                {{ dateLabel }} · {{ departure.boat_name }}
            </div>
        </template>

        <template #header-close>
            <Icon icon="close-line" />
        </template>

        <template v-if="departure && status">
            <div
                class="d-flex align-items-start justify-content-between gap-3 mb-3"
            >
                <div class="min-w-0">
                    <div class="fw-semibold">
                        {{ departure.experience_title }}
                    </div>
                    <div class="text-muted fs-sm">
                        {{ departure.start_time }}
                        –
                        {{ departure.end_time }} ·
                        {{ departure.boat_name }}
                    </div>
                </div>
                <span
                    class="badge rounded-pill flex-shrink-0"
                    :class="`bg-${status.variant}-subtle text-${status.variant}`"
                >
                    {{ t(status.label) }}
                </span>
            </div>

            <div class="mb-1">
                <div
                    v-for="row in stats"
                    :key="row.label"
                    class="departure-stat-row d-flex justify-content-between gap-3"
                >
                    <span class="text-muted">{{ row.label }}</span>
                    <span class="fw-semibold">{{ row.value }}</span>
                </div>
            </div>

            <DepartureActions
                v-if="panel"
                :key="`${departure.id}-${panel}`"
                :departure="departure"
                :only="panel"
                class="mt-3"
                @dismiss="panel = null"
            />
        </template>

        <template #footer>
            <template
                v-if="
                    canEdit &&
                    departure &&
                    panel !== 'close' &&
                    panel !== 'reopen'
                "
            >
                <BButton
                    v-if="panel !== 'adjust'"
                    variant="light"
                    @click="openPanel('adjust')"
                >
                    <Icon icon="equalizer-line" class="me-1" />
                    {{ t('Adjust seating') }}
                </BButton>
                <BButton
                    v-if="departure.status === 'closed'"
                    variant="warning"
                    @click="openPanel('reopen')"
                >
                    {{ t('Reopen departure') }}
                </BButton>
                <BButton v-else variant="danger" @click="openPanel('close')">
                    <Icon icon="calendar-close-line" class="me-1" />
                    {{ t('Close departure') }}
                </BButton>
            </template>
            <Link
                v-if="departure"
                :href="departuresShow.url(departure.id)"
                class="btn btn-departure-save"
            >
                <Icon icon="pencil-line" class="me-1" />
                {{ t('Manage booking') }}
            </Link>
        </template>
    </BModal>
</template>
