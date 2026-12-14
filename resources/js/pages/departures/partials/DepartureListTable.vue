<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BCard, BCardHeader, BFormInput } from 'bootstrap-vue-next';
import { ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import DataTable from '@/theme/components/DataTable.vue';
import { show as departuresShow } from '@/routes/departures';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type {
    DepartureListTableProps,
    DepartureSearchEmits,
} from '@/types/departures';
import {
    formatDepartureDate,
    formatDepartureTime,
} from '@/lib/departureFormat';
import { departureStatusMeta } from '@/lib/departureStatus';

const props = defineProps<DepartureListTableProps>();
const emit = defineEmits<DepartureSearchEmits>();

const { t, locale } = useTranslations();

const searchText = ref(props.search);

watch(searchText, (value) => emit('update:search', value));
</script>

<template>
    <BCard no-body class="rounded-3">
        <BCardHeader
            class="border-light d-flex flex-wrap align-items-center justify-content-between gap-2"
        >
            <div class="d-flex flex-wrap align-items-center gap-3">
                <h5 class="card-title departure-title mb-0">
                    {{ t('Departure list') }}
                </h5>
                <span class="text-muted fs-sm">
                    {{
                        t('{count} departures · {boat}', {
                            count: list.total,
                            boat: boatName,
                        })
                    }}
                </span>
            </div>

            <BFormInput
                v-model="searchText"
                type="search"
                class="departure-search"
                :placeholder="t('Search booking')"
                :aria-label="t('Search booking')"
            />
        </BCardHeader>

        <DataTable
            :paginator="list"
            :label="t('departures')"
            @page-change="emit('page-change', $event)"
        >
            <th data-col-name="experience">{{ t('Experience') }}</th>
            <th data-col-name="boat_name">{{ t('Boat') }}</th>
            <th data-col-name="operator">{{ t('Operator') }}</th>
            <th data-col-name="departure">{{ t('Departure') }}</th>
            <th data-col-name="end_time">{{ t('Return') }}</th>
            <th data-col-name="seat_limit" class="text-end">
                {{ t('Assigned') }}
            </th>
            <th data-col-name="booked" class="text-end">{{ t('Sold') }}</th>
            <th data-col-name="held" class="text-end">{{ t('Held') }}</th>
            <th data-col-name="remaining" class="text-end">
                {{ t('Remaining') }}
            </th>
            <th data-col-name="checked_in" class="text-end">
                {{ t('Checked in') }}
            </th>
            <th data-col-name="status">{{ t('Status') }}</th>
            <th data-col-name="actions">{{ t('Actions') }}</th>

            <template #cell(experience)="{ item }">
                <div class="fw-semibold">{{ item.experience_title }}</div>
                <div class="text-muted fs-xs">{{ item.experience_type }}</div>
            </template>

            <template #cell(departure)="{ item }">
                {{ formatDepartureDate(item.date, locale) }},
                {{ formatDepartureTime(item.start_time, locale) }}
            </template>

            <template #cell(status)="{ item }">
                <span
                    class="badge rounded-pill"
                    :class="`bg-${departureStatusMeta[item.status].variant}-subtle text-${departureStatusMeta[item.status].variant}`"
                >
                    {{ t(departureStatusMeta[item.status].label) }}
                </span>
            </template>

            <template #cell(actions)="{ item }">
                <Link
                    :href="departuresShow.url(item.id)"
                    class="btn btn-light btn-icon departure-view-button"
                    :aria-label="t('View departure')"
                    :title="t('View departure')"
                >
                    <Icon icon="eye-line" />
                </Link>
            </template>
        </DataTable>
    </BCard>
</template>
