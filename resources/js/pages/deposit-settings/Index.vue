<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import {
    BAlert,
    BButton,
    BCard,
    BCardBody,
    BCardHeader,
    BFormInput,
    BFormSelect,
} from 'bootstrap-vue-next';
import { computed, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import LastUpdated from '@/theme/components/LastUpdated.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import BoatDepositSettingController from '@/actions/App/Modules/Setting/Http/Controllers/BoatDepositSettingController';
import type { DepositSettingsPageProps } from '@/types/deposit-settings';

const props = defineProps<DepositSettingsPageProps>();

const page = usePage();
const { t, locale } = useTranslations();

/**
 * Check whether the authenticated user has the given permission.
 */
const can = (permission: string): boolean =>
    page.props.auth.permissions.includes(permission);

const initialSetting = props.settingsByTarget[props.selectedTarget];

const form = useForm({
    target: props.selectedTarget,
    rule_type: initialSetting?.rule_type ?? 'percentage',
    value: initialSetting?.value ?? '',
});

const ruleOptions = computed(() => [
    {
        value: 'percentage',
        label: t('Percentage'),
        description: t('Deposit as a share of the ticket total.'),
    },
    {
        value: 'fixed_per_seat',
        label: t('Fixed amount per seat'),
        description: t('Flat deposit charged per booked seat.'),
    },
]);

const valueSuffix = computed(() =>
    form.rule_type === 'percentage' ? '%' : '€',
);

const targetGroups = computed(() => {
    const groups: {
        label: string;
        options: { value: string; text: string }[];
    }[] = [];

    for (const target of props.targets) {
        const groupLabel = t(target.group);
        let group = groups.find((item) => item.label === groupLabel);

        if (!group) {
            group = { label: groupLabel, options: [] };
            groups.push(group);
        }

        group.options.push({
            value: target.value,
            text:
                target.value === 'global'
                    ? t(target.label)
                    : (target.labels?.[locale.value] ??
                      target.labels?.en ??
                      target.label),
        });
    }

    return groups;
});

watch(
    () => props.selectedTarget,
    (target) => {
        applyTarget(target);
    },
);

function applyTarget(value: string): void {
    const setting = props.settingsByTarget[value] ?? null;

    form.target = value;
    form.rule_type = setting?.rule_type ?? 'percentage';
    form.value = setting?.value ?? '';
    form.clearErrors();
}

function onTargetChange(value: string): void {
    if (!value || value === form.target) {
        return;
    }

    applyTarget(value);
}

function submit(): void {
    if (!can('Settings Edit')) {
        return;
    }

    form.put(BoatDepositSettingController.update.url(), {
        preserveScroll: true,
        preserveState: true,
        only: ['selectedTarget', 'settingsByTarget', 'targets'],
        onSuccess: () => applyTarget(form.target),
    });
}
</script>

<template>
    <PageBreadcrumb
        :title="t('Deposit Settings')"
        :subtitle="t('Configure deposit calculation per boat or experience.')"
    />

    <BCard no-body class="rounded-4 shadow-sm deposit-settings-card">
        <BCardHeader class="border-0 pb-0">
            <h4 class="card-title mb-0">{{ t('Deposit Settings') }}</h4>
        </BCardHeader>

        <BCardBody>
            <form @submit.prevent="submit">
                <div class="mb-2">
                    <label for="deposit-target" class="form-label">
                        {{ t('Boat / Experience') }}
                    </label>
                    <BFormSelect
                        id="deposit-target"
                        :model-value="form.target"
                        :options="targetGroups"
                        @update:model-value="onTargetChange(String($event))"
                    >
                        <template #first>
                            <option value="" disabled>
                                {{ t('Select boat or experience.') }}
                            </option>
                        </template>
                    </BFormSelect>
                    <InputError :message="form.errors.target" />
                </div>

                <div class="mb-2">
                    <label class="form-label">
                        {{ t('Deposit calculation type') }}
                    </label>
                    <div class="row g-3">
                        <div
                            v-for="option in ruleOptions"
                            :key="option.value"
                            class="col-md-6"
                        >
                            <label
                                class="deposit-rule-card d-flex gap-2 align-items-start border rounded-3 p-2 h-100 mb-0"
                                :class="{
                                    'is-selected':
                                        form.rule_type === option.value,
                                }"
                                :for="`rule-${option.value}`"
                            >
                                <input
                                    :id="`rule-${option.value}`"
                                    v-model="form.rule_type"
                                    class="form-check-input mt-1 flex-shrink-0"
                                    type="radio"
                                    name="rule_type"
                                    :value="option.value"
                                />
                                <span>
                                    <span class="fw-semibold d-block">
                                        {{ option.label }}
                                    </span>
                                    <span
                                        class="text-muted small d-block lh-sm mt-1"
                                    >
                                        {{ option.description }}
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <InputError :message="form.errors.rule_type" />
                </div>

                <div class="mb-2">
                    <label for="deposit-value" class="form-label">
                        {{ t('Deposit value') }}
                    </label>
                    <div class="input-group">
                        <BFormInput
                            id="deposit-value"
                            v-model="form.value"
                            type="number"
                            min="0"
                            :max="
                                form.rule_type === 'percentage'
                                    ? 100
                                    : undefined
                            "
                            step="0.01"
                            :placeholder="t('Enter value.')"
                        />
                        <span class="input-group-text">{{ valueSuffix }}</span>
                    </div>
                    <InputError :message="form.errors.value" />
                </div>

                <div
                    class="alert bg-dark bg-opacity-10 p-2 d-flex gap-2 align-items-start mb-2"
                    role="alert"
                >
                    <span class="avatar-sm flex-shrink-0">
                        <span
                            class="avatar-title rounded fs-lg bg-primary-subtle text-primary"
                        >
                            <Icon icon="information-line" />
                        </span>
                    </span>
                    <span>
                        {{
                            t(
                                'Changes will apply to new bookings only. Existing confirmed bookings remain unchanged.',
                            )
                        }}
                    </span>
                </div>

                <BButton
                    v-if="can('Settings Edit')"
                    type="submit"
                    variant="primary"
                    class="w-100 btn-deposit-save"
                    :disabled="form.processing"
                >
                    {{ t('Save settings') }}
                </BButton>

                <LastUpdated :setting="settingsByTarget[form.target]" />

                <p class="text-muted text-left small mt-3 mb-0">
                    {{
                        t(
                            'All settings changes must be recorded with the administrator and timestamp.',
                        )
                    }}
                </p>
            </form>
        </BCardBody>
    </BCard>
</template>

<style scoped>
.deposit-settings-card {
    max-width: 640px;
}
.deposit-settings-card :deep(.card-title) {
    position: relative;
    padding-inline-start: 0.75rem;
}

.deposit-rule-card {
    cursor: pointer;
    background-color: var(--bs-body-bg);
    transition:
        border-color 0.15s ease,
        background-color 0.15s ease;
}

.deposit-rule-card.is-selected {
    border-color: var(--bs-primary) !important;
    background-color: rgba(var(--bs-primary-rgb), 0.06);
}

.btn-deposit-save {
    --bs-btn-color: #fff;
    --bs-btn-bg: #c4a04a;
    --bs-btn-border-color: #c4a04a;
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: #b08f3e;
    --bs-btn-hover-border-color: #b08f3e;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #9c7e35;
    --bs-btn-active-border-color: #9c7e35;
    --bs-btn-disabled-color: #fff;
    --bs-btn-disabled-bg: #c4a04a;
    --bs-btn-disabled-border-color: #c4a04a;
}
</style>
