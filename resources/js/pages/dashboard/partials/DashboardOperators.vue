<script setup lang="ts">
import {
    BButton,
    BSpinner,
    BTableSimple,
    BTbody,
    BTd,
    BTh,
    BThead,
    BTr,
} from 'bootstrap-vue-next';
import { useBookingFormat } from '@/composables/bookings/useBookingFormat';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type {
    DashboardOperatorsEmits,
    DashboardOperatorsProps,
} from '@/types/dashboard';

defineProps<DashboardOperatorsProps>();
const emit = defineEmits<DashboardOperatorsEmits>();

const { t } = useTranslations();
const { formatMoney } = useBookingFormat();
</script>

<template>
    <div>
        <div v-if="!operators" class="d-flex justify-content-center py-4">
            <BSpinner variant="primary" />
        </div>

        <BTableSimple
            v-else
            responsive
            hover
            class="table-custom table-centered mb-0"
        >
            <BThead class="bg-light align-middle bg-opacity-25 thead-sm">
                <BTr>
                    <BTh scope="col" class="text-uppercase fs-xxs">
                        {{ t('Operator') }}
                    </BTh>
                    <BTh scope="col" class="text-uppercase fs-xxs text-end">
                        {{ t('Bookings') }}
                    </BTh>
                    <BTh scope="col" class="text-uppercase fs-xxs text-end">
                        {{ t('Down Payments') }}
                    </BTh>
                </BTr>
            </BThead>
            <BTbody>
                <BTr v-for="operator in operators" :key="operator.id">
                    <BTd>
                        <button
                            type="button"
                            class="btn btn-link p-0 text-reset fw-medium text-start"
                            @click="emit('select', operator.id)"
                        >
                            {{ operator.name }}
                        </button>
                    </BTd>
                    <BTd class="text-end">{{ operator.bookings }}</BTd>
                    <BTd class="text-end">
                        {{ formatMoney(operator.deposits, currency) }}
                    </BTd>
                </BTr>
                <BTr v-if="operators.length === 0">
                    <BTd colspan="3" class="text-center text-muted">
                        {{ t('Nothing found.') }}
                    </BTd>
                </BTr>
            </BTbody>
        </BTableSimple>

        <div class="d-flex justify-content-end mt-3">
            <BButton
                variant="primary"
                class="d-inline-flex align-items-center gap-1"
                :disabled="exporting || !canExport"
                data-test="export-dashboard-button"
                @click="emit('export')"
            >
                <Icon icon="download-2-line" class="fs-lg" />
                <span>{{ t('Export CSV') }}</span>
            </BButton>
        </div>
    </div>
</template>
