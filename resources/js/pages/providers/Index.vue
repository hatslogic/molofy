<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import {
    BButton,
    BButtonGroup,
    BCard,
    BCardBody,
    BCardFooter,
    BCardHeader,
} from 'bootstrap-vue-next';
import { computed, ref } from 'vue';
import { useProviderFilters } from '@/composables/providers/useProviderFilters';
import { useProviderRenewal } from '@/composables/providers/useProviderRenewal';
import { useTranslations } from '@/composables/useTranslations';
import BoatEditModal from '@/pages/providers/partials/BoatEditModal.vue';
import ProviderBoatsList from '@/pages/providers/partials/ProviderBoatsList.vue';
import ProviderCard from '@/pages/providers/partials/ProviderCard.vue';
import ProviderScanAccess from '@/pages/providers/partials/ProviderScanAccess.vue';
import ProviderViewModal from '@/pages/providers/partials/ProviderViewModal.vue';
import DataTable from '@/theme/components/DataTable.vue';
import FilterBar from '@/theme/components/FilterBar.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import PerPageSelect from '@/theme/components/PerPageSelect.vue';
import TablePagination from '@/theme/components/TablePagination.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { FilterField } from '@/types/filter';
import type {
    ProviderBoat,
    ProviderIndexPageProps,
    ProviderListItem,
} from '@/types/provider';

defineProps<ProviderIndexPageProps>();

const page = usePage();
const { t } = useTranslations();
const { filters, perPage, loading, onPageChange, refresh } =
    useProviderFilters();
const { renewingId, renew } = useProviderRenewal(refresh);

type ViewMode = 'list' | 'table';

const SKELETON_CARDS = 3;
const VIEW_STORAGE_KEY = 'providers-view-mode';

const savedView =
    typeof window !== 'undefined'
        ? window.localStorage.getItem(VIEW_STORAGE_KEY)
        : null;
const viewMode = ref<ViewMode>(savedView === 'table' ? 'table' : 'list');

/**
 * Switch between list and table view and persist the choice.
 */
const setViewMode = (mode: ViewMode): void => {
    viewMode.value = mode;
    if (typeof window !== 'undefined') {
        window.localStorage.setItem(VIEW_STORAGE_KEY, mode);
    }
};

const filterFields = computed<FilterField[]>(() => [
    {
        type: 'search',
        key: 'search',
        label: t('Search'),
        placeholder: t('Search operator, code, contact or email...'),
        cols: { sm: 12, md: 6, lg: 5 },
    },
]);

const viewOpen = ref(false);
const viewProvider = ref<ProviderListItem | null>(null);
const editOpen = ref(false);
const editProvider = ref<ProviderListItem | null>(null);
const editBoat = ref<ProviderBoat | null>(null);

/**
 * Check whether the authenticated user has the given permission.
 */
const can = (permission: string): boolean =>
    page.props.auth.permissions.includes(permission);

/**
 * Open the read-only operator details modal.
 */
const openView = (provider: ProviderListItem): void => {
    viewProvider.value = provider;
    viewOpen.value = true;
};

/**
 * Open the boat experiences edit modal.
 */
const openEdit = (provider: ProviderListItem, boat: ProviderBoat): void => {
    editProvider.value = provider;
    editBoat.value = boat;
    editOpen.value = true;
};
</script>

<template>
    <div>
        <Head :title="t('Operator / Provider')" />
        <PageBreadcrumb
            :title="t('Operator / Provider')"
            :subtitle="
                t(
                    'View operator details and manage private boarding scan access data.',
                )
            "
            :parent="t('Administration')"
        />

        <FilterBar v-model="filters" :fields="filterFields" />

        <BCard no-body>
            <BCardHeader
                class="border-light d-flex align-items-center justify-content-between gap-2"
            >
                <PerPageSelect v-model="perPage" />

                <BButtonGroup size="sm" :aria-label="t('View Mode')">
                    <BButton
                        :variant="viewMode === 'list' ? 'primary' : 'light'"
                        :title="t('List View')"
                        :aria-label="t('List View')"
                        @click="setViewMode('list')"
                    >
                        <Icon icon="list-unordered" class="fs-base" />
                    </BButton>
                    <BButton
                        :variant="viewMode === 'table' ? 'primary' : 'light'"
                        :title="t('Table View')"
                        :aria-label="t('Table View')"
                        @click="setViewMode('table')"
                    >
                        <Icon icon="table-line" class="fs-base" />
                    </BButton>
                </BButtonGroup>
            </BCardHeader>

            <DataTable
                v-if="viewMode === 'table'"
                :paginator="providers"
                :label="t('operators')"
                :loading="loading"
                @page-change="onPageChange"
            >
                <th
                    data-col-name="expand"
                    class="text-center"
                    :sortable="false"
                ></th>
                <th data-col-name="company_name" :sortable="false">
                    {{ t('Company') }}
                </th>
                <th data-col-name="contact_person" :sortable="false">
                    {{ t('Contact') }}
                </th>
                <th data-col-name="email" :sortable="false">
                    {{ t('Email') }}
                </th>
                <th data-col-name="phone" :sortable="false">
                    {{ t('Phone') }}
                </th>
                <th data-col-name="boats_count" :sortable="false">
                    {{ t('Boats') }}
                </th>
                <th data-col-name="experiences_count" :sortable="false">
                    {{ t('Experiences') }}
                </th>
                <th data-col-name="action" :sortable="false">
                    {{ t('Actions') }}
                </th>

                <template #cell(expand)="{ toggleExpansion, expansionShowing }">
                    <BButton
                        variant="light"
                        class="btn-icon btn-sm rounded-circle"
                        :title="
                            expansionShowing
                                ? t('Hide Boats & Experiences')
                                : t('Show Boats & Experiences')
                        "
                        :aria-label="
                            expansionShowing
                                ? t('Hide Boats & Experiences')
                                : t('Show Boats & Experiences')
                        "
                        :aria-expanded="expansionShowing"
                        @click="toggleExpansion"
                    >
                        <Icon
                            :icon="
                                expansionShowing
                                    ? 'arrow-up-s-line'
                                    : 'arrow-down-s-line'
                            "
                            class="fs-lg"
                        />
                    </BButton>
                </template>

                <template #cell(company_name)="{ item }">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar-sm">
                            <span
                                class="avatar-title bg-warning-subtle text-warning rounded"
                            >
                                <Icon icon="ship-line" class="fs-lg" />
                            </span>
                        </span>
                        <h5 class="text-nowrap fs-base mb-0 lh-base">
                            {{ item.company_name }}
                        </h5>
                    </div>
                </template>

                <template #cell(contact_person)="{ item }">
                    {{ item.contact_person || '—' }}
                </template>

                <template #cell(email)="{ item }">
                    {{ item.email || '—' }}
                </template>

                <template #cell(phone)="{ item }">
                    {{ item.phone || '—' }}
                </template>

                <template #cell(boats_count)="{ item }">
                    {{ item.boats_count }}
                </template>

                <template #cell(experiences_count)="{ item }">
                    {{ item.experiences_count }}
                </template>

                <template #cell(action)="{ item }">
                    <div
                        class="d-flex align-items-center justify-content-center gap-1"
                    >
                        <BButton
                            variant="light"
                            class="btn-icon btn-sm rounded-circle"
                            :title="t('View Operator')"
                            :aria-label="t('View Operator')"
                            @click="openView(item)"
                        >
                            <Icon icon="eye-line" class="fs-lg" />
                        </BButton>
                        <BButton
                            v-if="can('Providers Edit')"
                            variant="light"
                            class="btn-icon btn-sm rounded-circle"
                            :disabled="renewingId === item.id"
                            :title="t('Regenerate Scan Access')"
                            :aria-label="t('Regenerate Scan Access')"
                            @click="renew(item.id)"
                        >
                            <Icon icon="refresh-line" class="fs-lg" />
                        </BButton>
                    </div>
                </template>

                <template #row-expansion="{ item }">
                    <div class="p-3 bg-light bg-opacity-50 rounded-3">
                        <ProviderBoatsList
                            :provider="item"
                            :can-edit-boats="can('Boats Edit')"
                            @edit-boat="openEdit"
                        />
                        <ProviderScanAccess
                            class="mt-2"
                            :provider="item"
                            :can-renew="can('Providers Edit')"
                            :renewing="renewingId === item.id"
                            @renew="renew($event.id)"
                        />
                    </div>
                </template>
            </DataTable>

            <template v-else>
                <BCardBody>
                    <template v-if="providers">
                        <ProviderCard
                            v-for="provider in providers.data"
                            :key="provider.id"
                            :provider="provider"
                            :can-edit-boats="can('Boats Edit')"
                            :can-renew="can('Providers Edit')"
                            :renewing="renewingId === provider.id"
                            @view="openView"
                            @edit-boat="openEdit"
                            @renew="renew($event.id)"
                        />
                        <p
                            v-if="providers.data.length === 0"
                            class="text-muted text-center mb-0 py-4"
                        >
                            {{ t('No operators found.') }}
                        </p>
                    </template>
                    <template v-else>
                        <div
                            v-for="n in SKELETON_CARDS"
                            :key="n"
                            class="border rounded-3 p-3 mb-3 placeholder-glow"
                        >
                            <span class="placeholder col-4 mb-3"></span>
                            <span class="placeholder col-12 py-4 mb-2"></span>
                            <span class="placeholder col-12 py-3"></span>
                        </div>
                    </template>
                </BCardBody>

                <BCardFooter v-if="providers" class="border-light">
                    <TablePagination
                        :current-page="providers.current_page"
                        :per-page="providers.per_page"
                        :total-items="providers.total"
                        :label="t('operators')"
                        @update:current-page="onPageChange"
                    />
                </BCardFooter>
            </template>
        </BCard>

        <ProviderViewModal v-model="viewOpen" :provider="viewProvider" />
        <BoatEditModal
            v-model="editOpen"
            :provider="editProvider"
            :boat="editBoat"
            @saved="refresh"
        />
    </div>
</template>
