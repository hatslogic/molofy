import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import UserController from '@/actions/App/Modules/User/Http/Controllers/UserController';
import { useConfirm } from '@/composables/useConfirm';
import { useTranslations } from '@/composables/useTranslations';
import { filter as filterUsers } from '@/routes/users';
import type { UserListItem } from '@/types/user';

type DefaultSort = { sortBy: string; sortOrder: 'asc' | 'desc' };

/**
 * Manage users index filters, sorting, pagination, and delete visits.
 */
export function useUserFilters(defaultSort: DefaultSort) {
    const { t } = useTranslations();
    const { confirmDelete } = useConfirm();

    const filters = ref<Record<string, string>>({ search: '', status: '' });
    const perPage = ref(10);
    const sortBy = ref(defaultSort.sortBy);
    const sortOrder = ref(defaultSort.sortOrder);
    const loading = ref(false);

    let cancelFetch: (() => void) | undefined;
    let debounceTimer: ReturnType<typeof setTimeout> | undefined;

    /**
     * Load the users list with the current filters.
     */
    const fetchUsers = (page = 1): void => {
        cancelFetch?.();
        loading.value = true;

        // Send only the filters that have a value.
        const data: Record<string, string | number> = Object.fromEntries(
            Object.entries(filters.value).filter(([, value]) => value !== ''),
        );
        data.per_page = perPage.value;
        data.sort_by = sortBy.value;
        data.sort_order = sortOrder.value;

        if (page > 1) {
            data.page = page;
        }

        router.post(filterUsers.url(), data, {
            only: ['users'],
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

    onMounted(() => fetchUsers());
    onBeforeUnmount(() => {
        clearTimeout(debounceTimer);
        cancelFetch?.();
    });

    watch(
        filters,
        () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchUsers(), 250);
        },
        { deep: true },
    );

    watch([perPage, sortBy, sortOrder], () => fetchUsers());

    /**
     * Apply the sort chosen in the data table.
     */
    const onSort = (by: string, order: 'asc' | 'desc'): void => {
        sortBy.value = by;
        sortOrder.value = order;
    };

    /**
     * Change the current users list page.
     */
    const onPageChange = (page: number): void => {
        fetchUsers(page);
    };

    /**
     * Confirm and delete the selected user, then reload the list.
     */
    const destroyUser = async (user: UserListItem): Promise<void> => {
        const confirmed = await confirmDelete(
            t('Are You Sure You Want To Delete This User?'),
            t('Delete User'),
        );

        if (!confirmed) {
            return;
        }

        router.delete(UserController.destroy.url(user.id), {
            preserveScroll: true,
            onSuccess: () => fetchUsers(),
        });
    };

    return {
        filters,
        perPage,
        loading,
        onSort,
        onPageChange,
        destroyUser,
    };
}
