import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useFileExport } from '@/composables/useFileExport';
import { useTranslations } from '@/composables/useTranslations';
import { exportMethod, filter as filterBookings } from '@/routes/bookings';
import type { BookingStatKey } from '@/types/booking';

type DefaultSort = { sortBy: string; sortOrder: 'asc' | 'desc' };

/**
 * Manage bookings index filters, sorting and pagination visits.
 */
export function useBookingFilters(defaultSort: DefaultSort) {
    const { t } = useTranslations();
    const filters = ref<Record<string, string>>({
        search: '',
        experience: '',
        departure_from: '',
        departure_to: '',
        provider: '',
        booking_status: '',
        payment_status: '',
        entry_status: '',
        unresolved_payment: '',
    });
    const perPage = ref(10);
    const sortBy = ref(defaultSort.sortBy);
    const sortOrder = ref(defaultSort.sortOrder);
    const loading = ref(false);

    let cancelFetch: (() => void) | undefined;
    let debounceTimer: ReturnType<typeof setTimeout> | undefined;

    /**
     * Clear the filters driven by the stats cards.
     */
    const clearStatFilters = (): void => {
        filters.value.booking_status = '';
        filters.value.entry_status = '';
        filters.value.unresolved_payment = '';
    };

    /**
     * Resolve which stats card matches the current status filters.
     */
    const activeStatKey = computed<BookingStatKey | null>(() => {
        const { booking_status, entry_status, unresolved_payment } =
            filters.value;

        if (
            booking_status === '' &&
            entry_status === '' &&
            unresolved_payment === ''
        ) {
            return 'total';
        }

        if (
            booking_status === 'confirmed' &&
            entry_status === '' &&
            unresolved_payment === ''
        ) {
            return 'confirmed';
        }

        if (
            booking_status === 'cancelled' &&
            entry_status === '' &&
            unresolved_payment === ''
        ) {
            return 'cancelled';
        }

        if (
            entry_status === 'checked_in' &&
            booking_status === '' &&
            unresolved_payment === ''
        ) {
            return 'checked_in';
        }

        if (
            unresolved_payment === '1' &&
            booking_status === '' &&
            entry_status === ''
        ) {
            return 'unresolved';
        }

        return null;
    });

    /**
     * Apply or toggle the list filters for a clicked stats card.
     */
    const applyStatFilter = (key: BookingStatKey): void => {
        if (key === 'total' || activeStatKey.value === key) {
            clearStatFilters();

            return;
        }

        clearStatFilters();

        if (key === 'confirmed') {
            filters.value.booking_status = 'confirmed';
        } else if (key === 'cancelled') {
            filters.value.booking_status = 'cancelled';
        } else if (key === 'checked_in') {
            filters.value.entry_status = 'checked_in';
        } else if (key === 'unresolved') {
            filters.value.unresolved_payment = '1';
        }
    };

    /**
     * Build the request data from the non-empty filters, the sort and the page size.
     */
    const buildData = (): Record<string, string | number> => {
        const data: Record<string, string | number> = Object.fromEntries(
            Object.entries(filters.value).filter(([, value]) => value !== ''),
        );
        data.per_page = perPage.value;
        data.sort_by = sortBy.value;
        data.sort_order = sortOrder.value;

        return data;
    };

    const { exporting, download: exportBookings } = useFileExport({
        url: () => exportMethod.url(),
        defaultFilename: 'bookings.csv',
        body: buildData,
        errorMessage: () => t('The bookings could not be exported.'),
    });

    /**
     * Load the bookings list and stats with the current filters.
     */
    const fetchBookings = (page = 1): void => {
        cancelFetch?.();

        loading.value = true;

        const data = buildData();

        if (page > 1) {
            data.page = page;
        }

        router.post(filterBookings.url(), data, {
            only: ['bookings', 'stats'],
            preserveState: true,
            preserveScroll: true,
            preserveUrl: true,
            replace: true,
            onCancelToken: ({ cancel }) => {
                cancelFetch = cancel;
            },
            onFinish: () => {
                loading.value = false;
            },
        });
    };

    onMounted(() => fetchBookings());
    onBeforeUnmount(() => {
        clearTimeout(debounceTimer);
        cancelFetch?.();
    });

    watch(
        filters,
        () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchBookings(), 250);
        },
        { deep: true },
    );

    watch([perPage, sortBy, sortOrder], () => fetchBookings());

    /**
     * Apply the sort chosen in the data table.
     */
    const onSort = (by: string, order: 'asc' | 'desc'): void => {
        sortBy.value = by;
        sortOrder.value = order;
    };

    /**
     * Change the current bookings list page.
     */
    const onPageChange = (page: number): void => {
        fetchBookings(page);
    };

    return {
        filters,
        perPage,
        loading,
        exporting,
        exportBookings,
        activeStatKey,
        applyStatFilter,
        onSort,
        onPageChange,
    };
}
