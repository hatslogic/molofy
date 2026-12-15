import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import { index as departuresIndex } from '@/routes/departures';
import { toDateKey } from '@/lib/departureFormat';
import type { DepartureFilters, DepartureView } from '@/types/departures';

/**
 * Pick the day to preselect for a month: today when it falls inside it, otherwise the first day.
 */
function defaultDateForMonth(month: string): string {
    const today = toDateKey(new Date());

    return today.startsWith(month) ? today : `${month}-01`;
}

/**
 * Manage the departures page filters, month navigation and selected day.
 */
export function useDepartureFilters(getFilters: () => DepartureFilters) {
    const selectedDate = ref(defaultDateForMonth(getFilters().month));

    let searchTimer: ReturnType<typeof setTimeout> | undefined;

    onBeforeUnmount(() => {
        clearTimeout(searchTimer);
        router.cancelAll();
    });

    /**
     * Reload the departures data with the given filter changes, keeping scroll and local state.
     */
    const visit = (changes: Partial<DepartureFilters>): void => {
        const next = { ...getFilters(), ...changes };
        const data: Record<string, string | number> = { month: next.month };

        if (next.boat !== null) {
            data.boat = next.boat;
        }

        if (next.experience !== null) {
            data.experience = next.experience;
        }

        if (next.view === 'list') {
            data.view = next.view;

            if (next.search !== '') {
                data.search = next.search;
            }

            if (next.page > 1) {
                data.page = next.page;
            }
        }

        router.cancelAll();
        router.get(departuresIndex.url(), data, {
            only: ['boats', 'experiences', 'departures', 'list', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    /**
     * Switch to another boat and reset the experience filter, which belongs to the old boat.
     */
    const selectBoat = (boatId: number): void => {
        if (boatId !== getFilters().boat) {
            visit({ boat: boatId, experience: null, page: 1 });
        }
    };

    /**
     * Filter the calendar by experience, or show all experiences when null.
     */
    const selectExperience = (experienceId: number | null): void => {
        if (experienceId !== getFilters().experience) {
            visit({ experience: experienceId, page: 1 });
        }
    };

    /**
     * Load another month; the selected day moves into it unless it is already inside.
     */
    const changeMonth = (month: string): void => {
        if (month === getFilters().month) {
            return;
        }

        if (!selectedDate.value.startsWith(month)) {
            selectedDate.value = defaultDateForMonth(month);
        }

        visit({ month });
    };

    /**
     * Switch between calendar and list views.
     */
    const changeView = (view: DepartureView): void => {
        if (view !== getFilters().view) {
            visit({ view, page: 1 });
        }
    };

    /**
     * Search the list view by booking, after a short pause in typing.
     */
    const changeSearch = (search: string): void => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            if (search.trim() !== getFilters().search) {
                visit({ search: search.trim(), page: 1 });
            }
        }, 300);
    };

    /**
     * Go to another page of the list view.
     */
    const changePage = (page: number): void => {
        visit({ page });
    };

    /**
     * Mark a calendar day as selected for the departures panel.
     */
    const selectDate = (date: string): void => {
        selectedDate.value = date;
    };

    return {
        selectedDate,
        selectBoat,
        selectExperience,
        changeMonth,
        changeView,
        changeSearch,
        changePage,
        selectDate,
    };
}
