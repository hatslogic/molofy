import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted } from 'vue';
import { filter as filterDepartures } from '@/routes/departures';
import type { DepartureFilters, DepartureView } from '@/types/departures';

/**
 * Manage the departures page filters and month navigation via POST.
 */
export function useDepartureFilters(getFilters: () => DepartureFilters) {
    let searchTimer: ReturnType<typeof setTimeout> | undefined;

    onMounted(() => visit({}, viewProps(getFilters().view, true)));

    onBeforeUnmount(() => {
        clearTimeout(searchTimer);
        router.cancelAll();
    });

    /**
     * Props to reload for the given view, optionally including experiences.
     */
    function viewProps(
        view: DepartureView,
        withExperiences: boolean,
    ): string[] {
        const props =
            view === 'list' ? ['list', 'filters'] : ['departures', 'filters'];

        return withExperiences ? ['experiences', ...props] : props;
    }

    /**
     * Reload the departures data with the given filter changes, keeping scroll and local state.
     */
    function visit(changes: Partial<DepartureFilters>, only: string[]): void {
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
        router.post(filterDepartures.url(), data, {
            only,
            preserveState: true,
            preserveScroll: true,
            preserveUrl: true,
            replace: true,
        });
    }

    /**
     * Switch to another boat and reset the experience filter, which belongs to the old boat.
     */
    function selectBoat(boatId: number): void {
        if (boatId !== getFilters().boat) {
            visit(
                { boat: boatId, experience: null, page: 1 },
                viewProps(getFilters().view, true),
            );
        }
    }

    /**
     * Filter the calendar by experience, or show all experiences when null.
     */
    function selectExperience(experienceId: number | null): void {
        if (experienceId !== getFilters().experience) {
            visit(
                { experience: experienceId, page: 1 },
                viewProps(getFilters().view, false),
            );
        }
    }

    /**
     * Load another month of departures.
     */
    function changeMonth(month: string): void {
        if (month !== getFilters().month) {
            visit({ month }, ['departures', 'filters']);
        }
    }

    /**
     * Switch between calendar and list views.
     */
    function changeView(view: DepartureView): void {
        if (view !== getFilters().view) {
            visit({ view, page: 1 }, viewProps(view, false));
        }
    }

    /**
     * Search the list view by booking, after a short pause in typing.
     */
    function changeSearch(search: string): void {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            if (search.trim() !== getFilters().search) {
                visit({ search: search.trim(), page: 1 }, ['list', 'filters']);
            }
        }, 300);
    }

    /**
     * Go to another page of the list view.
     */
    function changePage(page: number): void {
        visit({ page }, ['list', 'filters']);
    }

    return {
        selectBoat,
        selectExperience,
        changeMonth,
        changeView,
        changeSearch,
        changePage,
    };
}
