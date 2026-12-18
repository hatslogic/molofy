<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BButton, BCard, BCardHeader } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useBookingFilters } from '@/composables/bookings/useBookingFilters';
import { useBookingFormat } from '@/composables/bookings/useBookingFormat';
import { useTranslations } from '@/composables/useTranslations';
import BookingStats from '@/pages/bookings/partials/BookingStats.vue';
import BookingStatusBadge from '@/pages/bookings/partials/BookingStatusBadge.vue';
import DataTable from '@/theme/components/DataTable.vue';
import FilterBar from '@/theme/components/FilterBar.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import BookingController from '@/actions/App/Modules/Booking/Http/Controllers/BookingController';
import type { BookingIndexPageProps } from '@/types/booking';
import type { FilterField } from '@/types/filter';

const props = defineProps<BookingIndexPageProps>();

const page = usePage();
const { t } = useTranslations();
const { formatMoney, formatDeparture } = useBookingFormat();
const defaultSort = { sortBy: 'created_at', sortOrder: 'desc' } as const;
const {
    filters,
    perPage,
    loading,
    exporting,
    exportBookings,
    activeStatKey,
    applyStatFilter,
    onSort,
    onPageChange,
} = useBookingFilters(defaultSort);

const perPageOptions = [5, 10, 15, 20, 50];

const filterFields = computed<FilterField[]>(() => [
    {
        type: 'search',
        key: 'search',
        label: t('Search'),
        placeholder: t('Search reference, guest, email or trip...'),
        cols: { sm: 12, md: 6, lg: 4 },
    },
    {
        type: 'select',
        key: 'experience',
        label: t('Experience'),
        placeholder: t('All'),
        multiple: true,
        cols: { sm: 6, md: 3, lg: 4 },
        options: props.filterOptions.experiences,
    },
    {
        type: 'date-range',
        key: 'departure',
        fromKey: 'departure_from',
        toKey: 'departure_to',
        label: t('Departure Date'),
        placeholder: t('Select Date Range'),
        cols: { sm: 12, md: 6, lg: 4 },
    },
    {
        type: 'select',
        key: 'provider',
        label: t('Operator / Provider'),
        placeholder: t('All'),
        multiple: true,
        cols: { sm: 6, md: 3, lg: 3 },
        options: props.filterOptions.providers,
    },
    {
        type: 'select',
        key: 'booking_status',
        label: t('Booking Status'),
        placeholder: t('All'),
        multiple: true,
        cols: { sm: 6, md: 3, lg: 3 },
        options: [
            { value: 'confirmed', label: t('Confirmed') },
            { value: 'pending_payment', label: t('Pending') },
            { value: 'partially_cancelled', label: t('Partially Cancelled') },
            { value: 'cancelled', label: t('Cancelled') },
            { value: 'expired', label: t('Expired') },
            { value: 'payment_unresolved', label: t('Examination Required') },
        ],
    },
    {
        type: 'select',
        key: 'payment_status',
        label: t('Payment Status'),
        placeholder: t('All'),
        multiple: true,
        cols: { sm: 6, md: 3, lg: 3 },
        options: [
            { value: 'paid', label: t('Paid') },
            { value: 'pending', label: t('Pending') },
            { value: 'failed', label: t('Failed') },
            { value: 'refunded', label: t('Refunded') },
            { value: 'partially_refunded', label: t('Partially Refunded') },
            { value: 'refund_pending', label: t('Refund Pending') },
            { value: 'examination_required', label: t('Examination Required') },
        ],
    },
    {
        type: 'select',
        key: 'entry_status',
        label: t('Entry Status'),
        placeholder: t('All'),
        multiple: true,
        cols: { sm: 6, md: 3, lg: 3 },
        options: [
            { value: 'checked_in', label: t('Checked In') },
            { value: 'not_checked_in', label: t('Did Not Check In') },
        ],
    },
    {
        type: 'select',
        key: 'unresolved_payment',
        label: t('Payment Follow-Up'),
        placeholder: t('All'),
        cols: { sm: 6, md: 3, lg: 3 },
        options: [{ value: '1', label: t('Unresolved Payments Only') }],
    },
]);

/**
 * Check whether the authenticated user has the given permission.
 */
const can = (permission: string): boolean =>
    page.props.auth.permissions.includes(permission);
</script>

<template>
    <div>
        <PageBreadcrumb
            :title="t('Bookings')"
            :subtitle="t('View and manage all experience bookings.')"
            :parent="t('Administration')"
        />

        <BookingStats
            :stats="stats"
            :active-key="activeStatKey"
            @select="applyStatFilter"
        />

        <FilterBar v-model="filters" :fields="filterFields" />

        <BCard no-body>
            <BCardHeader
                class="border-light d-flex align-items-center justify-content-between gap-2"
            >
                <select
                    v-model="perPage"
                    class="form-select form-control"
                    style="width: 5rem"
                    :aria-label="t('Rows Per Page')"
                >
                    <option
                        v-for="size in perPageOptions"
                        :key="size"
                        :value="size"
                    >
                        {{ size }}
                    </option>
                </select>

                <BButton
                    variant="light"
                    class="d-inline-flex align-items-center gap-1"
                    :disabled="exporting"
                    data-test="export-bookings-button"
                    @click="exportBookings"
                >
                    <Icon icon="download-2-line" class="fs-lg" />
                    <span>{{ t('Export CSV') }}</span>
                </BButton>
            </BCardHeader>

            <DataTable
                :paginator="bookings"
                :label="t('bookings')"
                :loading="loading"
                :default-sort-by="defaultSort.sortBy"
                :default-sort-order="defaultSort.sortOrder"
                @page-change="onPageChange"
                @sort="onSort"
            >
                <th data-col-name="booking_reference" :sortable="true">
                    {{ t('Booking Reference') }}
                </th>
                <th data-col-name="experience" :sortable="false">
                    {{ t('Experience') }}
                </th>
                <th data-col-name="guest_name" :sortable="true">
                    {{ t('Guest Name') }}
                </th>
                <th data-col-name="departure_at" :sortable="true">
                    {{ t('Date And Departure Time') }}
                </th>
                <th data-col-name="provider" :sortable="false">
                    {{ t('Operator / Provider') }}
                </th>
                <th data-col-name="guests" :sortable="false">
                    {{ t('Guests') }}
                </th>
                <th data-col-name="total_amount" :sortable="true">
                    {{ t('Total Booking Amount') }}
                </th>
                <th data-col-name="deposit_paid" :sortable="false">
                    {{ t('Down Payment Paid') }}
                </th>
                <th data-col-name="balance_due" :sortable="false">
                    {{ t('Remaining Balance Due') }}
                </th>
                <th data-col-name="booking_status" :sortable="true">
                    {{ t('Booking Status') }}
                </th>
                <th data-col-name="payment_status" :sortable="false">
                    {{ t('Payment Status') }}
                </th>
                <th data-col-name="entry_status" :sortable="false">
                    {{ t('Entry Status') }}
                </th>
                <th data-col-name="action" :sortable="false">
                    {{ t('Show') }}
                </th>

                <template #cell(booking_reference)="{ item }">
                    <div
                        class="border-start border-3 ps-2"
                        :class="{ 'border-danger': item.needs_attention }"
                        :style="
                            item.needs_attention
                                ? undefined
                                : { borderColor: 'transparent' }
                        "
                    >
                        <Link
                            :href="BookingController.show.url(item.id)"
                            class="fw-semibold text-nowrap"
                        >
                            {{ item.booking_reference }}
                        </Link>
                        <span
                            v-if="item.needs_attention"
                            class="d-block text-danger fs-sm text-nowrap"
                        >
                            <Icon icon="error-warning-line" class="me-1" />
                            {{ t('Payment Needs Attention') }}
                        </span>
                    </div>
                </template>

                <template #cell(experience)="{ item }">
                    {{ item.experience_title }}
                </template>

                <template #cell(guest_name)="{ item }">
                    <div class="fw-medium text-nowrap">
                        {{ item.guest_name || '—' }}
                    </div>
                    <div class="text-muted fs-sm">
                        {{ item.guest_email || '—' }}
                    </div>
                </template>

                <template #cell(departure_at)="{ item }">
                    <span class="text-nowrap">
                        {{
                            formatDeparture(
                                item.departure_date,
                                item.departure_time,
                            )
                        }}
                    </span>
                </template>

                <template #cell(provider)="{ item }">
                    {{ item.provider_name }}
                </template>

                <template #cell(guests)="{ item }">
                    {{ item.guests }}
                </template>

                <template #cell(total_amount)="{ item }">
                    {{ formatMoney(item.total_amount, item.currency) }}
                </template>

                <template #cell(deposit_paid)="{ item }">
                    {{ formatMoney(item.deposit_paid, item.currency) }}
                </template>

                <template #cell(balance_due)="{ item }">
                    {{
                        item.balance_due === null
                            ? '—'
                            : formatMoney(item.balance_due, item.currency)
                    }}
                </template>

                <template #cell(booking_status)="{ item }">
                    <BookingStatusBadge :status="item.booking_status" />
                </template>

                <template #cell(payment_status)="{ item }">
                    <BookingStatusBadge :status="item.payment_status" />
                </template>

                <template #cell(entry_status)="{ item }">
                    <BookingStatusBadge :status="item.entry_status" />
                </template>

                <template #cell(action)="{ item }">
                    <Link
                        v-if="can('Bookings View')"
                        :href="BookingController.show.url(item.id)"
                        class="btn btn-light btn-icon btn-sm rounded-circle"
                        :title="t('View Booking')"
                    >
                        <Icon icon="eye-line" class="fs-lg" />
                    </Link>
                    <span v-else class="text-muted">—</span>
                </template>
            </DataTable>
        </BCard>
    </div>
</template>
