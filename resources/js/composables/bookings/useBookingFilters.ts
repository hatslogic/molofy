import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useFileExport } from '@/composables/useFileExport';
import { useTranslations } from '@/composables/useTranslations';
import { exportMethod, filter as filterBookings } from '@/routes/bookings';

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

    let cancelFetch: (() => void) | undefined;
    let debounceTimer: ReturnType<typeof setTimeout> | undefined;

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
        exporting,
        exportBookings,
        onSort,
        onPageChange,
    };
}
