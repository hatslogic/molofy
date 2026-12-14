<script setup lang="ts">
import { BButton } from 'bootstrap-vue-next';
import { useProviderCard } from '@/composables/providers/useProviderCard';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { ProviderListItem } from '@/types/provider';

defineProps<{
    provider: ProviderListItem;
    canRenew: boolean;
    renewing: boolean;
}>();

const emit = defineEmits<{
    renew: [provider: ProviderListItem];
}>();

const { t } = useTranslations();
const { pinVisible, copied, togglePin, copyLink } = useProviderCard();
</script>

<template>
    <div>
        <template v-if="provider.scan_access?.scan_link">
            <div
                class="d-flex align-items-center justify-content-between gap-2 border bg-body rounded-3 p-2 mb-2"
            >
                <div class="d-flex align-items-center gap-2 text-truncate">
                    <span class="avatar-sm flex-shrink-0">
                        <span
                            class="avatar-title bg-warning-subtle text-warning rounded"
                        >
                            <Icon icon="link" class="fs-lg" />
                        </span>
                    </span>
                    <div class="text-truncate">
                        <div class="text-muted fs-xs">
                            {{ t('Private scan link') }}
                        </div>
                        <div class="fw-medium text-truncate">
                            {{ provider.scan_access.scan_link }}
                        </div>
                    </div>
                </div>
                <BButton
                    variant="light"
                    size="sm"
                    class="btn-icon"
                    :title="copied ? t('Copied') : t('Copy link')"
                    :aria-label="t('Copy link')"
                    @click="copyLink(provider.scan_access.scan_link)"
                >
                    <Icon
                        :icon="copied ? 'check-line' : 'file-copy-line'"
                        class="fs-lg"
                    />
                </BButton>
            </div>

            <div
                class="d-flex align-items-center justify-content-between gap-2 border bg-body rounded-3 p-2 mb-2"
            >
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar-sm">
                        <span
                            class="avatar-title bg-warning-subtle text-warning rounded"
                        >
                            <Icon icon="lock-line" class="fs-lg" />
                        </span>
                    </span>
                    <div>
                        <div class="text-muted fs-xs">{{ t('Scan PIN') }}</div>
                        <div v-if="provider.scan_access.pin" class="fw-medium">
                            {{
                                pinVisible ? provider.scan_access.pin : '••••••'
                            }}
                        </div>
                        <div v-else class="text-muted fs-sm">
                            {{
                                t(
                                    'PIN not available. Renew to issue a new one.',
                                )
                            }}
                        </div>
                    </div>
                </div>
                <BButton
                    v-if="provider.scan_access.pin"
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
            </div>
        </template>
        <p v-else-if="canRenew" class="text-muted fs-sm mb-2">
            {{ t('No scan link issued yet. Renew to create one.') }}
        </p>

        <BButton
            v-if="canRenew"
            variant="light"
            class="w-100"
            :disabled="renewing"
            @click="emit('renew', provider)"
        >
            <Icon icon="refresh-line" class="me-1" />
            {{ t('Renew scan link and PIN') }}
        </BButton>
    </div>
</template>
