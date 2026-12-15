<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import {
    BButton,
    BFormInput,
    BModal,
    BSpinner,
} from 'bootstrap-vue-next';
import { computed, ref, watch } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { useTranslations } from '@/composables/useTranslations';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import InputError from '@/theme/components/InputError.vue';
import { confirm } from '@/routes/two-factor';

type Props = {
    requiresConfirmation: boolean;
    twoFactorEnabled: boolean;
};

const props = defineProps<Props>();
const isOpen = defineModel<boolean>('isOpen');

const { t } = useTranslations();
const { resolvedAppearance } = useAppearance();
const copied = ref(false);
const { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } =
    useTwoFactorAuth();

const showVerificationStep = ref(false);
const code = ref('');

const modalTitle = computed(() => {
    if (props.twoFactorEnabled) {
        return t('Two-factor authentication enabled');
    }

    if (showVerificationStep.value) {
        return t('Verify authentication code');
    }

    return t('Enable two-factor authentication');
});

watch(
    () => isOpen.value,
    async (open) => {
        if (!open) {
            showVerificationStep.value = false;
            code.value = '';

            return;
        }

        if (!qrCodeSvg.value) {
            await fetchSetupData();
        }
    },
);

const copyKey = async (text: string) => {
    await navigator.clipboard.writeText(text);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
};

const handleNext = () => {
    if (props.requiresConfirmation) {
        showVerificationStep.value = true;

        return;
    }

    clearSetupData();
    isOpen.value = false;
};
</script>

<template>
    <BModal v-model="isOpen" :title="modalTitle" size="md" no-footer teleport-disabled>
        <div v-if="errors?.length" class="alert alert-danger">
            <div v-for="(err, i) in errors" :key="i">{{ err }}</div>
        </div>

        <template v-if="!showVerificationStep">
            <p class="text-muted">
                {{
                    t(
                        'Scan the QR code or enter the setup key in your authenticator app.',
                    )
                }}
            </p>

            <div
                class="d-flex justify-content-center my-3 p-3 border rounded-4"
            >
                <BSpinner v-if="!qrCodeSvg" />
                <div
                    v-else
                    v-html="qrCodeSvg"
                    :style="{
                        filter:
                            resolvedAppearance === 'dark'
                                ? 'invert(1) brightness(1.5)'
                                : undefined,
                    }"
                />
            </div>

            <div class="d-grid mb-3">
                <BButton variant="primary" @click="handleNext">
                    {{ t('Continue') }}
                </BButton>
            </div>

            <div class="d-flex align-items-center gap-2 mb-2">
                <hr class="flex-grow-1" />
                <span class="text-muted fs-sm">{{ t('Manual key') }}</span>
                <hr class="flex-grow-1" />
            </div>

            <div class="input-group">
                <BFormInput :model-value="manualSetupKey ?? ''" readonly />
                <BButton
                    variant="outline-secondary"
                    @click="copyKey(manualSetupKey || '')"
                >
                    {{ copied ? t('Copied') : t('Copy') }}
                </BButton>
            </div>
        </template>

        <Form
            v-else
            v-bind="confirm.form()"
            error-bag="confirmTwoFactorAuthentication"
            reset-on-error
            @finish="code = ''"
            @success="isOpen = false"
            #default="{ errors: formErrors, processing }"
        >
            <input type="hidden" name="code" :value="code" />
            <label class="form-label">{{ t('6-digit code') }}</label>
            <BFormInput
                v-model="code"
                maxlength="6"
                inputmode="numeric"
                class="mb-2"
                v-focus
            />
            <InputError :message="formErrors?.code" />
            <div class="d-flex gap-2 mt-3">
                <BButton
                    type="button"
                    variant="light"
                    class="flex-fill"
                    @click="showVerificationStep = false"
                >
                    {{ t('Back') }}
                </BButton>
                <BButton
                    type="submit"
                    variant="primary"
                    class="flex-fill"
                    :disabled="processing || code.length < 6"
                >
                    {{ t('Confirm') }}
                </BButton>
            </div>
        </Form>
    </BModal>
</template>