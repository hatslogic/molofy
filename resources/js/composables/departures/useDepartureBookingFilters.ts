import { router } from '@inertiajs/vue3';
import { onBeforeUnmount } from 'vue';
import { show as departuresShow } from '@/routes/departures';
import type { DepartureBookingFilters } from '@/types/departures';

/**
 * Manage the booking search and pagination of the departure details page.
 */
export function useDepartureBookingFilters(
    getDepartureId: () => number,
    getFilters: () => DepartureBookingFilters,
) {
    let searchTimer: ReturnType<typeof setTimeout> | undefined;

    onBeforeUnmount(() => {
        clearTimeout(searchTimer);
        router.cancelAll();
    });

    /**
     * Reload only the bookings with the given search text and page.
     */
    const visit = (search: string, page: number): void => {
        const data: Record<string, string | number> = {};

        if (search !== '') {
            data.search = search;
        }

        if (page > 1) {
            data.page = page;
        }

        router.cancelAll();
        router.get(departuresShow.url(getDepartureId()), data, {
            only: ['bookings', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    /**
     * Search bookings after a short pause in typing, starting from the first page.
     */
    const changeSearch = (search: string): void => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            if (search.trim() !== getFilters().search) {
                visit(search.trim(), 1);
            }
        }, 300);
    };

    /**
     * Go to another page of the booking list.
     */
    const changePage = (page: number): void => {
        visit(getFilters().search, page);
    };

    return { changeSearch, changePage };
}
