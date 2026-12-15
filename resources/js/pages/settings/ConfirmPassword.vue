<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { BButton, BCard, BCardBody, BCardHeader } from 'bootstrap-vue-next';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import PasswordInput from '@/theme/components/PasswordInput.vue';
// Passkey confirmation is disabled for now.
// import PasskeyVerify from '@/theme/features/PasskeyVerify.vue';
import { store } from '@/routes/password/confirm';
// import { confirm, confirmOptions } from '@/routes/passkey';

const { t } = useTranslations();

// const passkeyRoutes = {
//     options: confirmOptions(),
//     submit: confirm(),
// };
</script>

<template>
    <div>
        <Head :title="t('Confirm password')" />

        <PageBreadcrumb
            :title="t('Confirm password')"
            :parent="t('Settings')"
        />

        <BCard no-body class="rounded-4 mb-4">
            <BCardHeader class="border-0">
                <h4 class="card-title mb-1">{{ t('Confirm password') }}</h4>
                <p class="text-muted mb-0 fs-sm">
                    {{
                        t(
                            'This is a secure area. Please confirm your password to continue.',
                        )
                    }}
                </p>
            </BCardHeader>
            <BCardBody>
                <!-- Passkey confirmation is disabled for now.
                <PasskeyVerify
                    :routes="passkeyRoutes"
                    :label="t('Confirm with a passkey')"
                    :separator="t('Or confirm with password')"
                />
                -->

                <Form v-bind="store.form()" #default="{ errors, processing }">
                    <label for="password" class="form-label">
                        {{ t('Password') }}
                        <span class="text-danger">*</span>
                    </label>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        v-focus
                        autocomplete="current-password"
                    />
                    <InputError :message="errors.password" />

                    <BButton
                        type="submit"
                        variant="primary"
                        class="mt-3"
                        :disabled="processing"
                    >
                        {{ t('Confirm') }}
                    </BButton>
                </Form>
            </BCardBody>
        </BCard>
    </div>
</template>
