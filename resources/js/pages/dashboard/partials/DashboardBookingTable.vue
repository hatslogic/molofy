<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BCard, BCardHeader, BFormInput } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useBookingFormat } from '@/composables/bookings/useBookingFormat';
import { useTranslations } from '@/composables/useTranslations';
import BookingStatusBadge from '@/pages/bookings/partials/BookingStatusBadge.vue';
import DataTable from '@/theme/components/DataTable.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import { show } from '@/actions/App/Modules/Booking/Http/Controllers/BookingController';
import type {
    DashboardBookingTableEmits,
    DashboardBookingTableProps,
    DashboardSort,
} from '@/types/dashboard';

defineProps<DashboardBookingTableProps>();
const emit = defineEmits<DashboardBookingTableEmits>();
const search = defineModel<string>('search', { required: true });
const sortBy = defineModel<DashboardSort>('sortBy', { required: true });

const { t } = useTranslations();
const { formatMoney, formatDate } = useBookingFormat();

const sortOptions = computed<{ value: DashboardSort; label: string }[]>(() => [
    { value: 'standard', label: t('Standard') },
    { value: 'fewest_bookings', label: t('Fewest Bookings') },
    { value: 'most_bookings', label: t('Most Bookings') },
    { value: 'most_cancellations', label: t('Most Cancellations') },
]);
</script>

<template>
    <BCard no-body>
        <BCardHeader
            class="border-light d-flex flex-wrap align-items-center justify-content-between gap-2"
        >
            <div class="d-flex flex-wrap align-items-center gap-3">
                <h5 class="card-title mb-0">{{ t('Related Bookings') }}</h5>
                <span v-if="bookings" class="text-muted fs-sm">
                    {{ t('{count} Bookings', { count: bookings.total }) }}
                </span>
            </div>

            <div
                class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2"
            >
                <select
                    v-model="sortBy"
                    class="form-select dashboard-sort"
                    :aria-label="t('Sorting')"
                >
                    <option
                        v-for="option in sortOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <BFormInput
                    v-model="search"
                    type="search"
                    maxlength="100"
                    class="dashboard-search"
                    :placeholder="t('Search Booking')"
                    :aria-label="t('Search Booking')"
                />
            </div>
        </BCardHeader>

        <DataTable
            :paginator="bookings"
            :label="t('bookings')"
            :loading="loading"
            @page-change="emit('page-change', $event)"
        >
            <th data-col-name="booking_reference">{{ t('Booking') }}</th>
            <th data-col-name="departure_date">{{ t('Departure Date') }}</th>
            <th data-col-name="provider_name">{{ t('Operator') }}</th>
            <th data-col-name="experience_title">{{ t('Experience') }}</th>
            <th data-col-name="guests" class="text-end">{{ t('Guests') }}</th>
            <th data-col-name="total_amount" class="text-end">
                {{ t('Booking Value') }}
            </th>
            <th data-col-name="deposit_paid" class="text-end">
                {{ t('Down Payment') }}
            </th>
            <th data-col-name="refund_amount" class="text-end">
                {{ t('Refund') }}
            </th>
            <th data-col-name="status">{{ t('Status') }}</th>
            <th data-col-name="action" class="text-end">{{ t('Actions') }}</th>

            <template #cell(booking_reference)="{ item }">
                <Link :href="show.url(item.id)" class="fw-semibold text-nowrap">
                    {{ item.booking_reference }}
                </Link>
            </template>

            <template #cell(departure_date)="{ item }">
                <span class="text-nowrap">
                    {{ formatDate(item.departure_date) }}
                </span>
            </template>

            <template #cell(total_amount)="{ item }">
                <span class="text-nowrap">
                    {{ formatMoney(item.total_amount, item.currency) }}
                </span>
            </template>

            <template #cell(deposit_paid)="{ item }">
                <span class="text-nowrap">
                    {{ formatMoney(item.deposit_paid, item.currency) }}
                </span>
            </template>

            <template #cell(refund_amount)="{ item }">
                <span class="text-nowrap">
                    {{
                        item.refund_amount > 0
                            ? formatMoney(item.refund_amount, item.currency)
                            : '—'
                    }}
                </span>
            </template>

            <template #cell(status)="{ item }">
                <BookingStatusBadge :status="item.status" />
            </template>

            <template #cell(action)="{ item }">
                <Link
                    :href="show.url(item.id)"
                    class="btn btn-light btn-icon btn-sm rounded-circle"
                    :title="t('View Booking')"
                    :aria-label="t('View Booking')"
                >
                    <Icon icon="eye-line" class="fs-lg" />
                </Link>
            </template>
        </DataTable>
    </BCard>
</template>

<style scoped>
.dashboard-sort {
    width: auto;
    max-width: 100%;
}

.dashboard-search {
    flex: 0 1 14rem;
    width: 14rem;
    max-width: 100%;
}
</style>
