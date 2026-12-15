<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { BButton, BCard, BCardBody, BCardHeader } from 'bootstrap-vue-next';
import { onMounted, ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { regenerateRecoveryCodes } from '@/routes/two-factor';
import Icon from '@/theme/components/wrappers/Icon.vue';

const { t } = useTranslations();
const { recoveryCodesList, fetchRecoveryCodes, errors } = useTwoFactorAuth();
const visible = ref(false);

onMounted(async () => {
    if (!recoveryCodesList.value.length) {
        await fetchRecoveryCodes();
    }
});
</script>

<template>
    <BCard no-body class="rounded-4 mt-4">
        <BCardHeader class="border-0">
            <h4 class="card-title mb-1">{{ t('Recovery codes') }}</h4>
            <p class="text-muted mb-0 fs-sm">
                {{ t('Store these in a secure place. Each code works once.') }}
            </p>
        </BCardHeader>
        <BCardBody class="pt-0">
            <BButton variant="outline-primary" @click="visible = !visible">
                <Icon :icon="visible ? 'eye-off-line' : 'eye-line'" class="me-1" />
                {{
                    visible
                        ? t('Hide recovery codes')
                        : t('View recovery codes')
                }}
            </BButton>

            <div v-if="errors?.length" class="alert alert-danger mt-3">
                <div v-for="(err, i) in errors" :key="i">{{ err }}</div>
            </div>

            <div v-if="visible" class="mt-3">
                <div
                    class="bg-light rounded-3 p-3 font-monospace fs-sm"
                >
                    <div
                        v-for="(recoveryCode, index) in recoveryCodesList"
                        :key="index"
                    >
                        {{ recoveryCode }}
                    </div>
                </div>

                <Form
                    v-if="recoveryCodesList.length"
                    v-bind="regenerateRecoveryCodes.form()"
                    method="post"
                    :options="{ preserveScroll: true }"
                    class="mt-3"
                    @success="fetchRecoveryCodes"
                    #default="{ processing }"
                >
                    <BButton
                        type="submit"
                        variant="secondary"
                        :disabled="processing"
                    >
                        {{ t('Regenerate codes') }}
                    </BButton>
                </Form>
            </div>
        </BCardBody>
    </BCard>
</template>