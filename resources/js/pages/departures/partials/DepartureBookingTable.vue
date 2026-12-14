<script setup lang="ts">
import { BCard, BCardHeader, BFormInput } from 'bootstrap-vue-next';
import { ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import DataTable from '@/theme/components/DataTable.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import { bookingStatusMeta } from '@/lib/bookingStatus';
import { formatDepartureDate, formatMoney } from '@/lib/departureFormat';
import type {
    DepartureBookingTableProps,
    DepartureSearchEmits,
} from '@/types/departures';

const props = defineProps<DepartureBookingTableProps>();
const emit = defineEmits<DepartureSearchEmits>();

const { t, locale } = useTranslations();

const searchText = ref(props.search);

watch(searchText, (value) => emit('update:search', value));
</script>

<template>
    <BCard no-body class="rounded-3">
        <BCardHeader
            class="border-light d-flex flex-wrap align-items-center justify-content-between gap-2"
        >
            <div class="d-flex flex-wrap align-items-center gap-3">
                <h5 class="card-title departure-title mb-0">
                    {{ t('Booking list') }}
                </h5>
                <span class="text-muted fs-sm">
                    {{ t('{count} bookings', { count: bookings.total }) }}
                </span>
            </div>

            <BFormInput
                v-model="searchText"
                type="search"
                class="departure-search"
                :placeholder="t('Search booking')"
                :aria-label="t('Search booking')"
            />
        </BCardHeader>

        <DataTable
            :paginator="bookings"
            :label="t('bookings')"
            @page-change="emit('page-change', $event)"
        >
            <th data-col-name="booking_reference">{{ t('Booking') }}</th>
            <th data-col-name="guest_name">{{ t('Guest') }}</th>
            <th data-col-name="travel_date">{{ t('Travel date') }}</th>
            <th data-col-name="operator">{{ t('Operator') }}</th>
            <th data-col-name="experience">{{ t('Experience') }}</th>
            <th data-col-name="guests" class="text-end">{{ t('Guests') }}</th>
            <th data-col-name="total_amount" class="text-end">
                {{ t('Booking value') }}
            </th>
            <th data-col-name="deposit_amount" class="text-end">
                {{ t('Down payment') }}
            </th>
            <th data-col-name="refund_amount" class="text-end">
                {{ t('Refund') }}
            </th>
            <th data-col-name="status">{{ t('Status') }}</th>
            <th data-col-name="actions">{{ t('Actions') }}</th>

            <template #cell(booking_reference)="{ item }">
                <span class="fw-semibold">{{ item.booking_reference }}</span>
            </template>

            <template #cell(travel_date)>
                {{ formatDepartureDate(departure.date, locale) }}
            </template>

            <template #cell(operator)>{{ departure.operator }}</template>

            <template #cell(experience)>
                {{ departure.experience_title }}
            </template>

            <template #cell(total_amount)="{ item }">
                {{ formatMoney(item.total_amount, item.currency, locale) }}
            </template>

            <template #cell(deposit_amount)="{ item }">
                {{ formatMoney(item.deposit_amount, item.currency, locale) }}
            </template>

            <template #cell(refund_amount)="{ item }">
                <template
                    v-if="item.refund_amount && Number(item.refund_amount) > 0"
                >
                    {{ formatMoney(item.refund_amount, item.currency, locale) }}
                </template>
                <template v-else>–</template>
            </template>

            <template #cell(status)="{ item }">
                <span
                    class="badge rounded-pill"
                    :class="`bg-${bookingStatusMeta[item.status].variant}-subtle text-${bookingStatusMeta[item.status].variant}`"
                >
                    {{ t(bookingStatusMeta[item.status].label) }}
                </span>
            </template>

            <template #cell(actions)>
                <button
                    type="button"
                    class="btn btn-light btn-icon departure-view-button"
                    :aria-label="t('View booking')"
                    :title="t('View booking')"
                >
                    <Icon icon="eye-line" />
                </button>
            </template>
        </DataTable>
    </BCard>
</template>
