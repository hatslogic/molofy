<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { BCard, BCardBody, BCol, BFormInput, BRow } from 'bootstrap-vue-next';
import { ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { dashboard } from '@/routes';
import { experiences } from '@/routes/operator';
import type { OperatorExperiencesPageProps } from '@/types/operator';

const props = defineProps<OperatorExperiencesPageProps>();

const { t } = useTranslations();
const selectedDate = ref(props.date);

/**
 * Reload the experiences list for the selected date.
 */
const visitDate = (date: string): void => {
    router.get(
        experiences.url(props.scanKey, { query: { date } }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

watch(selectedDate, (date) => {
    if (date && date !== props.date) {
        visitDate(date);
    }
});

watch(
    () => props.date,
    (date) => {
        selectedDate.value = date;
    },
);
</script>

<template>
    <div>
        <Head :title="t('Experiences List')" />

        <div
            class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4"
        >
            <div>
                <h3 class="mb-1">{{ t('Experiences List') }}</h3>
                <p class="text-muted mb-0">
                    {{
                        t(
                            'Departures assigned to your operation for the selected date.',
                        )
                    }}
                </p>
            </div>
            <Link :href="dashboard.url()" class="btn btn-light">
                {{ t('Back to Dashboard') }}
            </Link>
        </div>

        <BCard no-body class="border-0 shadow-sm rounded-4 mb-4">
            <BCardBody class="p-4">
                <label for="experience-date" class="form-label">
                    {{ t('Date') }}
                </label>
                <BFormInput
                    id="experience-date"
                    v-model="selectedDate"
                    type="date"
                    style="max-width: 16rem"
                />
            </BCardBody>
        </BCard>

        <BRow v-if="props.departures.length" class="g-3">
            <BCol
                v-for="departure in props.departures"
                :key="departure.id"
                cols="12"
                md="6"
                xl="4"
            >
                <BCard no-body class="h-100 border-0 shadow-sm rounded-4">
                    <BCardBody class="p-4">
                        <h5 class="mb-2">{{ departure.experience_title }}</h5>
                        <p class="text-muted mb-3">{{ departure.boat_name }}</p>
                        <dl class="row mb-0 small">
                            <dt class="col-5">{{ t('Departure') }}</dt>
                            <dd class="col-7">
                                {{ departure.departure_time }} –
                                {{ departure.return_time }}
                            </dd>
                            <dt class="col-5">{{ t('Bookings') }}</dt>
                            <dd class="col-7">
                                {{ departure.bookings_count }}
                            </dd>
                            <dt class="col-5">{{ t('Checked In') }}</dt>
                            <dd class="col-7">
                                {{ departure.checked_in_count }}
                            </dd>
                            <dt class="col-5">{{ t('Status') }}</dt>
                            <dd class="col-7 text-capitalize">
                                {{ departure.status }}
                            </dd>
                        </dl>
                    </BCardBody>
                </BCard>
            </BCol>
        </BRow>

        <BCard v-else no-body class="border-0 shadow-sm rounded-4">
            <BCardBody class="p-4 text-muted">
                {{ t('No departures are assigned to you for this date.') }}
            </BCardBody>
        </BCard>
    </div>
</template>
