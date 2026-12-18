<script setup lang="ts" generic="T extends object">
import { BCardFooter, BSpinner, BTable } from 'bootstrap-vue-next';
import { Fragment, ref, useSlots } from 'vue';
import type { VNode } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import TablePagination from '@/theme/components/TablePagination.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';

type Field = {
    key: string;
    label: string;
    thClass?: string;
    tdClass?: string;
    isSortable: boolean;
};

type SortOrder = 'asc' | 'desc';

const props = withDefaults(
    defineProps<{
        paginator?: {
            data: T[];
            current_page: number;
            per_page: number;
            total: number;
        };
        label: string;
        loading?: boolean;
        defaultSortBy?: string;
        defaultSortOrder?: SortOrder;
    }>(),
    { loading: false, defaultSortBy: '', defaultSortOrder: 'asc' },
);

const emit = defineEmits<{
    pageChange: [page: number];
    sort: [sortBy: string, sortOrder: SortOrder];
}>();

const slots = useSlots();
const { t } = useTranslations();

const sortBy = ref(props.defaultSortBy);
const sortOrder = ref<SortOrder>(props.defaultSortOrder);

/**
 * Sort by the given column, toggling the order when it is already active.
 */
const sortColumn = (key: string): void => {
    if (sortBy.value === key) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortBy.value = key;
        sortOrder.value = 'asc';
    }

    emit('sort', sortBy.value, sortOrder.value);
};

/**
 * Build the table fields from the <th data-col-name> tags.
 */
const toFields = (nodes: VNode[] = []): Field[] =>
    nodes.flatMap((node) => {
        // v-for wraps its items in a fragment
        if (node.type === Fragment) {
            return toFields(node.children as VNode[]);
        }

        const key = node.props?.['data-col-name'];

        if (!key) {
            return [];
        }

        return [
            {
                key: String(key),
                label: String(node.children ?? '').trim(),
                thClass: node.props?.class,
                tdClass: node.props?.class,
                // Set :sortable="true" on the <th> to enable server-side sorting.
                isSortable: node.props?.sortable === true,
            },
        ];
    });

/**
 * Names of the custom cell slots passed by the page.
 */
const cellSlots = () =>
    Object.keys(slots).filter((name) =>
        name.startsWith('cell('),
    ) as `cell(${string})`[];
</script>

<template>
    <div
        v-if="!paginator || loading"
        class="d-flex justify-content-center align-items-center py-5"
    >
        <BSpinner variant="primary" />
    </div>

    <template v-else>
        <BTable show-empty :empty-text="t('Nothing found.')" :fields="toFields(slots.default?.()) as never"
            :items="paginator.data" responsive class="table-custom table-centered table-select w-100 mb-0"
            thead-class="bg-light align-middle bg-opacity-25 thead-sm" hover>
            <template #head()="data">
                <a v-if="(data.field as unknown as Field).isSortable" href="#"
                    class="link-reset d-inline-flex align-items-center gap-1 text-uppercase fs-xxs"
                    @click.prevent="sortColumn(data.field.key)">
                    {{ data.label }}
                    <Icon :icon="sortBy === data.field.key
                        ? (sortOrder === 'asc' ? 'arrow-up-line' : 'arrow-down-line')
                        : 'expand-up-down-line'" :class="{ 'text-muted': sortBy !== data.field.key }" />
                </a>
                <span v-else class="text-uppercase fs-xxs">{{ data.label }}</span>
            </template>

            <template v-for="name in cellSlots()" :key="name" #[name]="slotProps">
                <slot :name="name" v-bind="slotProps" />
            </template>

            <template v-if="slots['row-expansion']" #row-expansion="slotProps">
                <slot name="row-expansion" v-bind="slotProps" />
            </template>
        </BTable>

        <BCardFooter class="border-0">
            <TablePagination :current-page="paginator.current_page" :per-page="paginator.per_page"
                :total-items="paginator.total" :label="label" @update:current-page="
                    (page: number) => emit('pageChange', page)
                " />
        </BCardFooter>
    </template>
</template>