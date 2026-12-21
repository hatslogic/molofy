import { router } from '@inertiajs/vue3';
import { onBeforeUnmount } from 'vue';
import { filter as filterBookings } from '@/routes/departures/bookings';
import type { DepartureBookingFilters } from '@/types/departures';

/**
 * Manage the booking search and pagination of the departure details page via POST.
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
    function visit(search: string, page: number): void {
        const data: Record<string, string | number> = {};

        if (search !== '') {
            data.search = search;
        }

        if (page > 1) {
            data.page = page;
        }

        router.cancelAll();
        router.post(filterBookings.url(getDepartureId()), data, {
            only: ['bookings', 'filters'],
            preserveState: true,
            preserveScroll: true,
            preserveUrl: true,
            replace: true,
        });
    }

    /**
     * Search bookings after a short pause in typing, starting from the first page.
     */
    function changeSearch(search: string): void {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            if (search.trim() !== getFilters().search) {
                visit(search.trim(), 1);
            }
        }, 300);
    }

    /**
     * Go to another page of the booking list.
     */
    function changePage(page: number): void {
        visit(getFilters().search, page);
    }

    return { changeSearch, changePage };
}
