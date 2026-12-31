<script setup lang="ts">
import { BCard, BCardBody, BCardHeader } from 'bootstrap-vue-next';
import { useTemplateRef } from 'vue';
import { useDashboardFilters } from '@/composables/dashboard/useDashboardFilters';
import { useTranslations } from '@/composables/useTranslations';
import DashboardBookingTable from '@/pages/dashboard/partials/DashboardBookingTable.vue';
import DashboardFilters from '@/pages/dashboard/partials/DashboardFilters.vue';
import DashboardOperators from '@/pages/dashboard/partials/DashboardOperators.vue';
import DashboardStats from '@/pages/dashboard/partials/DashboardStats.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import type { DashboardOverviewProps } from '@/types/dashboard';

const props = defineProps<DashboardOverviewProps>();

const { t } = useTranslations();
const {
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
} = useDashboardFilters(props.filterOptions);

const bookingSection = useTemplateRef<HTMLElement>('bookingSection');

/**
 * Filter by the clicked operator and scroll to its bookings.
 */
const onSelectOperator = (id: number): void => {
    selectOperator(id);
    bookingSection.value?.scrollIntoView({ behavior: 'smooth' });
};
</script>

<template>
    <div>
        <PageBreadcrumb :title="t('Down Payment Overview')" />

        <BCard no-body>
            <BCardHeader
                class="border-light d-flex flex-wrap align-items-center justify-content-between gap-3"
            >
                <div>
                    <h5 class="card-title mb-1">
                        {{ t('Down Payment Overview') }}
                    </h5>
                    <p class="text-muted mb-0">
                        {{
                            t(
                                'Filter by time period and operator to check deposits.',
                            )
                        }}
                    </p>
                </div>

                <DashboardFilters
                    v-model="filters"
                    :providers="filterOptions.providers"
                    :errors="errors"
                    :loading="loading"
                    @apply="applyFilters"
                />
            </BCardHeader>

            <BCardBody>
                <h6 class="mb-3">{{ t('Overview') }}</h6>
                <DashboardStats :overview="overview" />

                <h6 class="mt-4 mb-3">{{ t('Overview By Operator') }}</h6>
                <DashboardOperators
                    :operators="operators"
                    :currency="overview?.currency ?? 'EUR'"
                    :exporting="exporting"
                    :can-export="(overview?.bookings ?? 0) > 0"
                    @select="onSelectOperator"
                    @export="exportBookings"
                />
            </BCardBody>
        </BCard>

        <div ref="bookingSection">
            <DashboardBookingTable
                v-model:search="search"
                v-model:sort-by="sortBy"
                :bookings="bookings"
                :loading="loading"
                @page-change="onPageChange"
            />
        </div>
    </div>
</template>
