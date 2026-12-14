<script setup lang="ts">
import { BButton } from 'bootstrap-vue-next';
import { useTranslations } from '@/composables/useTranslations';
import ProviderBoatsList from '@/pages/providers/partials/ProviderBoatsList.vue';
import ProviderScanAccess from '@/pages/providers/partials/ProviderScanAccess.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { ProviderCardEmits, ProviderCardProps } from '@/types/provider';

defineProps<ProviderCardProps>();
const emit = defineEmits<ProviderCardEmits>();

const { t } = useTranslations();
</script>

<template>
    <div class="border rounded-3 p-3 mb-3">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="avatar-sm">
                    <span
                        class="avatar-title bg-warning-subtle text-warning rounded"
                    >
                        <Icon icon="ship-line" class="fs-lg" />
                    </span>
                </span>
                <div>
                    <h5 class="mb-0 fs-base">{{ provider.company_name }}</h5>
                    <span class="text-muted fs-xs">
                        {{ t(':count boats', { count: provider.boats_count }) }}
                        ·
                        {{
                            t(':count experiences', {
                                count: provider.experiences_count,
                            })
                        }}
                    </span>
                </div>
            </div>
            <BButton
                variant="light"
                size="sm"
                class="btn-icon"
                :title="t('View operator')"
                :aria-label="t('View operator')"
                @click="emit('view', provider)"
            >
                <Icon icon="eye-line" class="fs-lg" />
            </BButton>
        </div>

        <ProviderBoatsList
            class="mt-3"
            :provider="provider"
            :can-edit-boats="canEditBoats"
            @edit-boat="(p, b) => emit('edit-boat', p, b)"
        />

        <ProviderScanAccess
            :provider="provider"
            :can-renew="canRenew"
            :renewing="renewing"
            @renew="emit('renew', $event)"
        />
    </div>
</template>
