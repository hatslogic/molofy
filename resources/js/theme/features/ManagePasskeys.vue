<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { BCard, BCardBody, BCardHeader } from 'bootstrap-vue-next';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import { useTranslations } from '@/composables/useTranslations';
import PasskeyItem from '@/theme/features/PasskeyItem.vue';
import PasskeyRegister from '@/theme/features/PasskeyRegister.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { Passkey } from '@/types/auth';

export type Props = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
};

withDefaults(defineProps<Props>(), {
    canManagePasskeys: false,
    passkeys: () => [],
});

const { t } = useTranslations();

const handleDelete = (id: number, onError: () => void) => {
    router.delete(destroy.url(id), {
        preserveScroll: true,
        onError,
    });
};
</script>

<template>
    <BCard v-if="canManagePasskeys" no-body class="rounded-4 mt-4">
        <BCardHeader class="border-0">
            <h4 class="card-title mb-1">{{ t('Passkeys') }}</h4>
            <p class="text-muted mb-0 fs-sm">
                {{ t('Manage passkeys for passwordless sign-in') }}
            </p>
        </BCardHeader>
        <BCardBody class="pt-0">
            <div v-if="passkeys.length" class="border rounded-4 overflow-hidden">
                <PasskeyItem
                    v-for="passkey in passkeys"
                    :key="passkey.id"
                    :passkey="passkey"
                    @remove="handleDelete"
                />
            </div>

            <div v-else class="text-center py-4 text-muted">
                <Icon icon="key-2-line" class="fs-1 d-block mb-2 mx-auto" />
                <p class="fw-semibold text-body mb-1">
                    {{ t('No passkeys yet') }}
                </p>
                <p class="fs-sm mb-0">
                    {{ t('Add a passkey to sign in without a password') }}
                </p>
            </div>

            <div class="mt-3">
                <PasskeyRegister @success="() => router.reload()" />
            </div>
        </BCardBody>
    </BCard>
</template>