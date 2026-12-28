<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    BButton,
    BCard,
    BCardBody,
    BCardHeader,
    BFormSelect,
} from 'bootstrap-vue-next';
import { computed, ref } from 'vue';
import { useConfirm } from '@/composables/useConfirm';
import { useTranslations } from '@/composables/useTranslations';
import BoatBasePriceModal from '@/pages/providers/partials/BoatBasePriceModal.vue';
import BoatSeasonalPriceModal from '@/pages/providers/partials/BoatSeasonalPriceModal.vue';
import BoatTimesModal from '@/pages/providers/partials/BoatTimesModal.vue';
import { categoryLabel } from '@/pages/providers/categoryLabel';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import ProviderBoatController from '@/actions/App/Modules/Provider/Http/Controllers/ProviderBoatController';
import { index as providersIndex } from '@/routes/providers';
import type {
    ProviderBoatSeasonalPrice,
    ProviderBoatShowPageProps,
} from '@/types/provider';

const props = defineProps<ProviderBoatShowPageProps>();

const page = usePage();
const { t, locale } = useTranslations();
const { confirmDelete } = useConfirm();
const boat = computed(() => props.boat);

const timesOpen = ref(false);
const basePriceOpen = ref(false);
const seasonalOpen = ref(false);
const editingSeasonal = ref<ProviderBoatSeasonalPrice | null>(null);

/**
 * Check whether the authenticated user has the given permission.
 */
const can = (permission: string): boolean =>
    page.props.auth.permissions.includes(permission);

const canEditBoats = computed(() => can('Boats Edit'));

const selectedExperience = computed(
    () =>
        props.boat.experiences.find(
            (experience) => experience.id === props.boat.selected_experience_id,
        ) ??
        props.boat.experiences[0] ??
        null,
);

const headerSubtitle = computed(() =>
    [
        props.boat.provider.company_name,
        props.boat.boat_type,
        t('Up To :count Guests', { count: props.boat.max_capacity }),
    ]
        .filter(Boolean)
        .join(' · '),
);

const experienceOptions = computed(() =>
    props.boat.experiences.map((experience) => ({
        value: experience.id,
        text: experience.title,
    })),
);

/**
 * Format a money amount in euro for the active locale.
 */
const formatMoney = (amount: string | number): string =>
    new Intl.NumberFormat(locale.value, {
        style: 'currency',
        currency: 'EUR',
    }).format(Number(amount));

/**
 * Display a time value or a dash when unset.
 */
const displayTime = (value: string | null): string => value ?? '—';

/**
 * Show the saved season name for a seasonal price row.
 */
const seasonalRowLabel = (row: ProviderBoatSeasonalPrice): string => {
    const season = props.boat.seasons.find((item) => item.id === row.season_id);

    return season?.name ?? '—';
};

/**
 * Look up a seasonal price for a category.
 */
const seasonalAmount = (
    row: ProviderBoatSeasonalPrice,
    categoryId: number,
): string =>
    row.prices.find((price) => price.category_id === categoryId)?.price ?? '—';

/**
 * Format a seasonal category price or a dash when unset.
 */
const seasonalPriceText = (
    row: ProviderBoatSeasonalPrice,
    categoryId: number,
): string => {
    const amount = seasonalAmount(row, categoryId);

    return amount === '—' ? '—' : formatMoney(amount);
};

/**
 * Switch the details page to another experience on this boat.
 */
const changeExperience = (experienceId: number): void => {
    router.get(
        ProviderBoatController.show.url(
            {
                provider: props.boat.provider.id,
                boat: props.boat.id,
            },
            { query: { experience: experienceId } },
        ),
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

/**
 * Open the add seasonal price modal.
 */
const openAddSeasonal = (): void => {
    editingSeasonal.value = null;
    seasonalOpen.value = true;
};

/**
 * Open the edit seasonal price modal for an existing month.
 */
const openEditSeasonal = (row: ProviderBoatSeasonalPrice): void => {
    editingSeasonal.value = row;
    seasonalOpen.value = true;
};

/**
 * Confirm and delete a recurring month price set.
 */
const destroySeasonal = async (
    row: ProviderBoatSeasonalPrice,
): Promise<void> => {
    if (!selectedExperience.value) {
        return;
    }

    const confirmed = await confirmDelete(
        t('Are You Sure You Want To Delete These Seasonal Prices?'),
        t('Delete Seasonal Prices'),
    );

    if (!confirmed) {
        return;
    }

    router.delete(
        ProviderBoatController.destroySeasonalPrices.url({
            provider: props.boat.provider.id,
            boat: props.boat.id,
            month: row.month,
        }),
        {
            data: { experience_id: selectedExperience.value.id },
            preserveScroll: true,
        },
    );
};
</script>

<template>
    <div>
        <Head :title="t('Boat Details')" />
        <PageBreadcrumb
            :title="t('Boat Details')"
            :subtitle="t('Boat experience, prices and times of a provider.')"
            :parent="t('Provider')"
            :parent-url="providersIndex.url()"
        />

        <BCard no-body class="rounded-3 mb-3">
            <BCardHeader
                class="border-light d-flex align-items-center justify-content-between gap-2"
            >
                <div>
                    <h5 class="card-title mb-1">{{ boat.name }}</h5>
                    <p class="text-muted fs-sm mb-0">{{ headerSubtitle }}</p>
                </div>
                <Link
                    :href="providersIndex.url()"
                    class="btn btn-light flex-shrink-0"
                >
                    {{ t('Back To List') }}
                </Link>
            </BCardHeader>
            <BCardBody v-if="boat.experiences.length > 1">
                <label class="form-label" for="boat-experience">{{
                    t('Experience')
                }}</label>
                <BFormSelect
                    id="boat-experience"
                    :model-value="selectedExperience?.id"
                    :options="experienceOptions"
                    @update:model-value="changeExperience(Number($event))"
                />
            </BCardBody>
        </BCard>

        <p v-if="!selectedExperience" class="text-muted">
            {{ t('No experiences found.') }}
        </p>

        <template v-else>
            <div class="row g-3 mb-3">
                <div class="col-lg-6">
                    <div class="card rounded-3 h-100 mb-0">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                {{ t('Boat & Experience') }}
                            </h5>
                        </div>
                        <div class="card-body">
                            <dl class="row fs-sm mb-0">
                                <dt class="col-6 fw-normal text-muted mb-2">
                                    {{ t('Experience Name') }}
                                </dt>
                                <dd class="col-6 fw-semibold text-end mb-2">
                                    {{ selectedExperience.title }}
                                </dd>
                                <dt class="col-6 fw-normal text-muted mb-2">
                                    {{ t('Boat Name') }}
                                </dt>
                                <dd class="col-6 fw-semibold text-end mb-2">
                                    {{ boat.name }}
                                </dd>
                                <dt class="col-6 fw-normal text-muted mb-2">
                                    {{ t('Boat Type') }}
                                </dt>
                                <dd class="col-6 fw-semibold text-end mb-2">
                                    {{ boat.boat_type || '—' }}
                                </dd>
                                <dt class="col-6 fw-normal text-muted mb-2">
                                    {{ t('Capacity') }}
                                </dt>
                                <dd class="col-6 fw-semibold text-end mb-2">
                                    {{
                                        t('Up To :count Guests', {
                                            count: boat.max_capacity,
                                        })
                                    }}
                                </dd>
                                <dt class="col-6 fw-normal text-muted mb-0">
                                    {{ t('Operator') }}
                                </dt>
                                <dd class="col-6 fw-semibold text-end mb-0">
                                    {{ boat.provider.company_name }}
                                </dd>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card rounded-3 h-100 mb-0">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                {{ t('Times & Online Limit') }}
                            </h5>
                        </div>
                        <div class="card-body">
                            <dl class="row fs-sm mb-0">
                                <dt class="col-6 fw-normal text-muted mb-2">
                                    {{ t('Departure') }}
                                </dt>
                                <dd class="col-6 fw-semibold text-end mb-2">
                                    {{
                                        displayTime(
                                            selectedExperience.default_departure_time,
                                        )
                                    }}
                                </dd>
                                <dt class="col-6 fw-normal text-muted mb-2">
                                    {{ t('Return') }}
                                </dt>
                                <dd class="col-6 fw-semibold text-end mb-2">
                                    {{
                                        displayTime(
                                            selectedExperience.default_return_time,
                                        )
                                    }}
                                </dd>
                                <dt class="col-6 fw-normal text-muted mb-3">
                                    {{ t('Online Space Limit') }}
                                </dt>
                                <dd class="col-6 fw-semibold text-end mb-3">
                                    {{ boat.online_seat_limit }}
                                </dd>
                            </dl>
                            <BButton
                                v-if="canEditBoats"
                                variant="light"
                                size="sm"
                                @click="timesOpen = true"
                            >
                                <Icon icon="pencil-line" class="me-1" />
                                {{ t('Edit Times') }}
                            </BButton>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card rounded-3 mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ t('Base Price') }}</h5>
                </div>
                <div class="card-body">
                    <dl class="row fs-sm mb-3">
                        <template
                            v-for="category in selectedExperience.categories"
                            :key="category.id"
                        >
                            <dt class="col-6 fw-normal text-muted mb-2">
                                {{ categoryLabel(category) }}
                            </dt>
                            <dd class="col-6 fw-semibold text-end mb-2">
                                {{ formatMoney(category.base_price) }}
                            </dd>
                        </template>
                    </dl>
                    <BButton
                        v-if="canEditBoats"
                        variant="light"
                        size="sm"
                        @click="basePriceOpen = true"
                    >
                        <Icon icon="pencil-line" class="me-1" />
                        {{ t('Edit Base Price') }}
                    </BButton>
                </div>
            </div>

            <div class="card rounded-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ t('Seasonal Prices') }}</h5>
                </div>
                <div class="card-body">
                    <div
                        v-if="selectedExperience.seasonal_prices.length === 0"
                        class="text-center py-3"
                    >
                        <p class="text-muted mb-3">
                            {{ t('No seasonal prices have been set yet.') }}
                        </p>
                        <BButton
                            v-if="canEditBoats"
                            variant="warning"
                            @click="openAddSeasonal"
                        >
                            {{ t('Add Seasonal Price') }}
                        </BButton>
                    </div>
                    <div v-else>
                        <div
                            v-for="row in selectedExperience.seasonal_prices"
                            :key="row.month"
                            class="border rounded-3 p-3 mb-3"
                        >
                            <div
                                class="d-flex align-items-center justify-content-between gap-2 mb-2"
                            >
                                <h6 class="mb-0">
                                    {{ seasonalRowLabel(row) }}
                                </h6>
                                <div
                                    v-if="canEditBoats"
                                    class="d-flex align-items-center gap-1"
                                >
                                    <BButton
                                        variant="light"
                                        size="sm"
                                        @click="openEditSeasonal(row)"
                                    >
                                        {{ t('Edit') }}
                                    </BButton>
                                    <BButton
                                        variant="light"
                                        size="sm"
                                        class="text-danger"
                                        @click="destroySeasonal(row)"
                                    >
                                        {{ t('Delete') }}
                                    </BButton>
                                </div>
                            </div>
                            <dl class="row fs-sm mb-0">
                                <template
                                    v-for="category in selectedExperience.categories"
                                    :key="`${row.month}-${category.id}`"
                                >
                                    <dt class="col-6 fw-normal text-muted mb-2">
                                        {{ categoryLabel(category) }}
                                    </dt>
                                    <dd class="col-6 fw-semibold text-end mb-2">
                                        {{
                                            seasonalPriceText(row, category.id)
                                        }}
                                    </dd>
                                </template>
                            </dl>
                        </div>
                        <BButton
                            v-if="canEditBoats"
                            variant="warning"
                            @click="openAddSeasonal"
                        >
                            {{ t('Add Seasonal Price') }}
                        </BButton>
                    </div>
                </div>
            </div>
        </template>

        <BoatTimesModal
            v-model="timesOpen"
            :boat="boat"
            :experience="selectedExperience"
        />
        <BoatBasePriceModal
            v-model="basePriceOpen"
            :boat="boat"
            :experience="selectedExperience"
        />
        <BoatSeasonalPriceModal
            v-model="seasonalOpen"
            :boat="boat"
            :experience="selectedExperience"
            :seasonal-price="editingSeasonal"
        />
    </div>
</template>
