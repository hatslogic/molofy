<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BButton, BCard, BCardHeader } from 'bootstrap-vue-next';
import { computed } from 'vue';
import UserController from '@/actions/App/Modules/User/Http/Controllers/UserController';
import { useInitials } from '@/composables/useInitials';
import { useTranslations } from '@/composables/useTranslations';
import { useUserFilters } from '@/composables/users/useUserFilters';
import DataTable from '@/theme/components/DataTable.vue';
import FilterBar from '@/theme/components/FilterBar.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import PerPageSelect from '@/theme/components/PerPageSelect.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { FilterField } from '@/types/filter';
import type { UserIndexPageProps } from '@/types/user';

defineProps<UserIndexPageProps>();

const page = usePage();
const { t } = useTranslations();
const { getInitials } = useInitials();
const defaultSort = { sortBy: 'first_name', sortOrder: 'asc' } as const;
const { filters, perPage, loading, onSort, onPageChange, destroyUser } =
    useUserFilters(defaultSort);

const filterFields = computed<FilterField[]>(() => [
    {
        type: 'search',
        key: 'search',
        label: t('Search'),
        placeholder: t('Search name, email or mobile...'),
        cols: { sm: 12, md: 6, lg: 5 },
    },
    {
        type: 'select',
        key: 'status',
        label: t('Status'),
        placeholder: t('All Statuses'),
        icon: 'shield-check-line',
        cols: { sm: 6, md: 3, lg: 3 },
        options: [
            { value: '1', label: t('Active') },
            { value: '0', label: t('Inactive') },
        ],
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
        <Head :title="t('Users')" />
        <PageBreadcrumb
            :title="t('Users')"
            :subtitle="t('Manage users, their status and access.')"
            :parent="t('Administration')"
        />

        <FilterBar v-model="filters" :fields="filterFields" />

        <BCard no-body>
            <BCardHeader
                class="border-light d-flex align-items-center justify-content-between gap-2"
            >
                <PerPageSelect v-model="perPage" />

                <Link
                    v-if="can('Users Create')"
                    :href="UserController.create.url()"
                    class="btn btn-secondary rounded-circle btn-icon ms-auto flex-shrink-0"
                    :title="t('Create User')"
                >
                    <Icon icon="add-line" class="fs-lg" />
                </Link>
            </BCardHeader>

            <DataTable
                :paginator="users"
                :label="t('users')"
                :loading="loading"
                :default-sort-by="defaultSort.sortBy"
                :default-sort-order="defaultSort.sortOrder"
                @page-change="onPageChange"
                @sort="onSort"
            >
                <th data-col-name="first_name" :sortable="true">
                    {{ t('Name') }}
                </th>
                <th data-col-name="email" :sortable="true">{{ t('Email') }}</th>
                <th data-col-name="phone" :sortable="true">{{ t('Phone') }}</th>
                <th data-col-name="created_at" :sortable="true">
                    {{ t('Created At') }}
                </th>
                <th data-col-name="status" :sortable="false">
                    {{ t('Status') }}
                </th>
                <th data-col-name="action" :sortable="false">
                    {{ t('Actions') }}
                </th>

                <template #cell(first_name)="{ item }">
                    <div class="d-flex align-items-center gap-2">
                        <div class="avatar-sm">
                            <span
                                class="avatar-title bg-secondary text-white fw-bold rounded-circle"
                            >
                                {{ getInitials(item.name) }}
                            </span>
                        </div>
                        <div>
                            <h5 class="text-nowrap fs-base mb-0 lh-base">
                                {{ item.name }}
                            </h5>
                        </div>
                    </div>
                </template>

                <template #cell(email)="{ item }">
                    <Link
                        v-if="can('Users Edit')"
                        :href="UserController.edit.url(item.id)"
                        class="link-reset"
                    >
                        {{ item.email }}
                    </Link>
                    <span v-else>{{ item.email }}</span>
                </template>

                <template #cell(phone)="{ item }">
                    {{ item.phone || '—' }}
                </template>

                <template #cell(created_at)="{ item }">
                    {{ item.created_date || '—' }}
                </template>

                <template #cell(status)="{ item }">
                    <span
                        class="badge badge-label"
                        :class="
                            item.is_active
                                ? 'bg-success-subtle text-success'
                                : 'bg-danger-subtle text-danger'
                        "
                    >
                        {{ item.is_active ? t('Active') : t('Inactive') }}
                    </span>
                </template>

                <template #cell(action)="{ item }">
                    <div
                        v-if="can('Users Edit')"
                        class="d-flex align-items-center justify-content-center gap-1"
                    >
                        <Link
                            :href="UserController.edit.url(item.id)"
                            class="btn btn-light btn-icon btn-sm rounded-circle"
                            :title="t('Edit')"
                        >
                            <Icon icon="edit-box-line" class="fs-lg" />
                        </Link>
                        <BButton
                            v-if="item.id !== page.props.auth.user?.id"
                            variant="light"
                            class="btn-icon btn-sm rounded-circle"
                            :title="t('Delete')"
                            @click="destroyUser(item)"
                        >
                            <Icon icon="delete-bin-line" class="fs-lg" />
                        </BButton>
                    </div>
                    <span v-else class="text-muted">—</span>
                </template>
            </DataTable>
        </BCard>
    </div>
</template>
