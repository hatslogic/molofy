import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useFileExport } from '@/composables/useFileExport';
import { useTranslations } from '@/composables/useTranslations';
import { exportMethod, filter as filterDashboard } from '@/routes/dashboard';
import type {
    DashboardFilterOptions,
    DashboardFilters,
    DashboardSort,
} from '@/types/dashboard';

/**
 * Manage the dashboard period filters, booking search, sorting and pagination.
 */
export function useDashboardFilters(options: DashboardFilterOptions) {
    const { t } = useTranslations();
    const filters = ref<DashboardFilters>({
        departure_from: options.departure_from,
        departure_to: options.departure_to,
        provider: '',
    });
    const search = ref('');
    const sortBy = ref<DashboardSort>('standard');
    const loading = ref(false);
    const errors = ref<Record<string, string>>({});

    let applied = { ...filters.value };
    let pending: DashboardFilters | undefined = applied;
    let cancelFetch: (() => void) | undefined;
    let debounceTimer: ReturnType<typeof setTimeout> | undefined;

    /**
     * Drop empty values from the period filters.
     */
    const periodData = (period: DashboardFilters): Record<string, string> =>
        Object.fromEntries(
            Object.entries(period).filter(([, value]) => value !== ''),
        );

    const { exporting, download: exportBookings } = useFileExport({
        url: () => exportMethod.url(),
        defaultFilename: 'down-payments.csv',
        body: () => periodData(applied),
        errorMessage: () => t('The bookings could not be exported.'),
    });

    /**
     * Load the bookings, and the overview when the period changes.
     */
    const fetchDashboard = (page = 1): void => {
        clearTimeout(debounceTimer);
        cancelFetch?.();

        const next = pending ?? applied;
        const withOverview = pending !== undefined;
        const data: Record<string, string | number> = {
            ...periodData(next),
            sort_by: sortBy.value,
            per_page: 10,
        };

        if (search.value.trim() !== '') {
            data.search = search.value.trim();
        }

        if (page > 1) {
            data.page = page;
        }

        loading.value = true;

        router.post(filterDashboard.url(), data, {
            only: withOverview
                ? ['overview', 'operators', 'bookings']
                : ['bookings'],
            preserveState: true,
            preserveScroll: true,
            preserveUrl: true,
            replace: true,
            onCancelToken: ({ cancel }) => {
                cancelFetch = cancel;
            },
            onSuccess: () => {
                if (!withOverview) {
                    return;
                }

                applied = next;
                pending = undefined;
                errors.value = {};
            },
            onError: (failed) => {
                pending = undefined;
                errors.value = failed;
            },
            onFinish: (visit) => {
                if (!visit.cancelled) {
                    loading.value = false;
                }
            },
        });
    };

    /**
     * Apply the chosen period and operator.
     */
    const applyFilters = (): void => {
        pending = { ...filters.value };
        fetchDashboard();
    };

    /**
     * Narrow the applied period to one operator.
     */
    const selectOperator = (id: number): void => {
        filters.value = { ...applied, provider: String(id) };
        applyFilters();
    };

    onMounted(() => fetchDashboard());
    onBeforeUnmount(() => {
        clearTimeout(debounceTimer);
        cancelFetch?.();
    });

    watch(search, () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchDashboard(), 300);
    });

    watch(sortBy, () => fetchDashboard());

    /**
     * Change the current bookings page.
     */
    const onPageChange = (page: number): void => {
        fetchDashboard(page);
    };

    return {
        filters,
        search,
        sortBy,
        loading,
        errors,
        exporting,
        exportBookings,
        applyFilters,
        selectOperator,
        onPageChange,
    };
}
