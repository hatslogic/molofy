<script setup lang="ts">
import { BButton, BModal } from 'bootstrap-vue-next';
import { computed, watch } from 'vue';
import { useProviderCard } from '@/composables/providers/useProviderCard';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { ProviderViewModalProps } from '@/types/provider';

const props = defineProps<ProviderViewModalProps>();

const open = defineModel<boolean>({ required: true });

const { t } = useTranslations();
const { pinVisible, copied, togglePin, copyLink } = useProviderCard();

watch([open, () => props.provider?.id], ([isOpen]) => {
    if (!isOpen) {
        pinVisible.value = false;
    }
});

/**
 * Turn a stored payment method code such as "bank_transfer" into a translated label.
 */
const paymentLabel = (code: string): string =>
    t(code.replace(/_/g, ' ').replace(/^./, (char) => char.toUpperCase()));

const paymentLabels = computed(() =>
    (props.provider?.accepted_payment_methods ?? []).map(paymentLabel),
);

const rows = computed(() => {
    const provider = props.provider;

    if (!provider) {
        return [];
    }

    return [
        { label: t('Operator/provider name'), value: provider.company_name },
        { label: t('Contact details'), value: provider.contact_person },
        { label: t('E-mail address'), value: provider.email },
        { label: t('Telephone number'), value: provider.phone },
        {
            label: t('Accepted payment methods'),
            value: paymentLabels.value
                .map((label, index) =>
                    index === 0 ? label : label.toLowerCase(),
                )
                .join(', '),
        },
        {
            label: t('Private scan link'),
            value: provider.scan_access?.scan_link ?? '',
        },
    ];
});

/**
 * Copy the private scan link, when one has been issued.
 */
const copyScanLink = (): void => {
    const link = props.provider?.scan_access?.scan_link;

    if (link) {
        void copyLink(link);
    }
};
</script>

<template>
    <BModal v-model="open" size="lg" scrollable>
        <template #title>
            <div class="fw-semibold">{{ t('Operator details') }}</div>
            <div v-if="provider" class="text-muted fs-base fw-normal">
                {{ provider.company_name }}
            </div>
        </template>

        <template v-if="provider">
            <div
                v-for="row in rows"
                :key="row.label"
                class="d-flex flex-wrap justify-content-between gap-3 py-2"
            >
                <span class="text-muted">{{ row.label }}</span>
                <span class="fw-medium text-end text-break">{{
                    row.value || '—'
                }}</span>
            </div>

            <div
                class="d-flex flex-wrap align-items-center justify-content-between gap-3 py-2"
            >
                <span class="text-muted">{{ t('Scan PIN') }}</span>
                <span
                    v-if="provider.scan_access?.pin"
                    class="d-inline-flex align-items-center gap-2 fw-medium"
                >
                    <span>{{
                        pinVisible ? provider.scan_access.pin : '••••••'
                    }}</span>
                    <BButton
                        variant="light"
                        size="sm"
                        class="btn-icon"
                        :title="pinVisible ? t('Hide PIN') : t('Show PIN')"
                        :aria-label="pinVisible ? t('Hide PIN') : t('Show PIN')"
                        @click="togglePin"
                    >
                        <Icon
                            :icon="pinVisible ? 'eye-off-line' : 'eye-line'"
                            class="fs-lg"
                        />
                    </BButton>
                </span>
                <span v-else class="fw-medium text-end">—</span>
            </div>

            <div
                v-if="paymentLabels.length"
                class="d-flex flex-wrap gap-2 mt-2"
            >
                <span
                    v-for="label in paymentLabels"
                    :key="label"
                    class="badge badge-label bg-light text-body rounded-pill px-3 py-2"
                >
                    {{ label }}
                </span>
            </div>
        </template>

        <template #footer>
            <BButton variant="light" @click="open = false">
                {{ t('Close') }}
            </BButton>
            <BButton
                v-if="provider?.scan_access?.scan_link"
                variant="primary"
                @click="copyScanLink"
            >
                {{ copied ? t('Copied') : t('Copy scan link') }}
            </BButton>
        </template>
    </BModal>
</template>
