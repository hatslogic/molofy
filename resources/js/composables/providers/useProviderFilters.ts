import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { filter as filterProviders } from '@/routes/providers';

/**
 * Manage the operator list search, pagination and reload visits.
 */
export function useProviderFilters() {
    const filters = ref<Record<string, string>>({ search: '' });
    const perPage = ref(5);
    const currentPage = ref(1);
    const loading = ref(false);

    let cancelFetch: (() => void) | undefined;
    let debounceTimer: ReturnType<typeof setTimeout> | undefined;

    /**
     * Load the providers list for the given page with the current filters.
     */
    const fetchProviders = (page = 1): void => {
        cancelFetch?.();
        currentPage.value = page;
        loading.value = true;

        const data: Record<string, string | number> = Object.fromEntries(
            Object.entries(filters.value).filter(([, value]) => value !== ''),
        );
        data.per_page = perPage.value;

        if (page > 1) {
            data.page = page;
        }

        router.post(filterProviders.url(), data, {
            only: ['providers'],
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

    onMounted(() => fetchProviders());
    onBeforeUnmount(() => {
        clearTimeout(debounceTimer);
        cancelFetch?.();
    });

    watch(
        filters,
        () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchProviders(), 250);
        },
        { deep: true },
    );

    watch(perPage, () => fetchProviders());

    /**
     * Change the current providers list page.
     */
    const onPageChange = (page: number): void => {
        fetchProviders(page);
    };

    /**
     * Reload the current page after a change such as a boat edit or a renewal.
     */
    const refresh = (): void => {
        fetchProviders(currentPage.value);
    };

    return {
        filters,
        perPage,
        loading,
        onPageChange,
        refresh,
    };
}
