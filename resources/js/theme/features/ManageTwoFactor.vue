<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { BButton, BCard, BCardBody, BCardHeader } from 'bootstrap-vue-next';
import { onUnmounted, ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import TwoFactorSetupModal from '@/theme/features/TwoFactorSetupModal.vue';
import TwoFactorRecoveryCodes from '@/theme/features/TwoFactorRecoveryCodes.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    canManageTwoFactor: false,
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const { t } = useTranslations();
const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref(false);

onUnmounted(() => clearTwoFactorAuthData());
</script>

<template>
    <BCard v-if="canManageTwoFactor" no-body class="rounded-4 mt-4">
        <BCardHeader class="border-0">
            <h4 class="card-title mb-1">{{ t('Two-factor authentication') }}</h4>
            <p class="text-muted mb-0 fs-sm">
                {{ t('Add an extra layer of security to your account') }}
            </p>
        </BCardHeader>
        <BCardBody class="pt-0">
            <template v-if="!twoFactorEnabled">
                <p class="text-muted">
                    {{
                        t(
                            'When enabled, you will be prompted for a code from your authenticator app when signing in.',
                        )
                    }}
                </p>
                <BButton
                    v-if="hasSetupData"
                    variant="primary"
                    @click="showSetupModal = true"
                >
                    <Icon icon="shield-check-line" class="me-1" />
                    {{ t('Continue setup') }}
                </BButton>
                <Form
                    v-else
                    v-bind="enable.form()"
                    @success="showSetupModal = true"
                    #default="{ processing }"
                >
                    <BButton type="submit" variant="primary" :disabled="processing">
                        {{ t('Enable 2FA') }}
                    </BButton>
                </Form>
            </template>

            <template v-else>
                <p class="text-muted">
                    {{
                        t(
                            'Two-factor authentication is enabled for your account.',
                        )
                    }}
                </p>
                <Form v-bind="disable.form()" #default="{ processing }">
                    <BButton
                        type="submit"
                        variant="danger"
                        :disabled="processing"
                    >
                        {{ t('Disable 2FA') }}
                    </BButton>
                </Form>
                <TwoFactorRecoveryCodes />
            </template>
        </BCardBody>
    </BCard>

    <TwoFactorSetupModal
        v-model:isOpen="showSetupModal"
        :requires-confirmation="props.requiresConfirmation"
        :two-factor-enabled="props.twoFactorEnabled"
    />
</template>