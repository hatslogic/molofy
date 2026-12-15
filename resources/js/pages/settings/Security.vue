<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { BButton, BCard, BCardBody, BCardHeader } from 'bootstrap-vue-next';
import SecurityController from '@/actions/App/Modules/Auth/Http/Controllers/Settings/SecurityController';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import PasswordInput from '@/theme/components/PasswordInput.vue';
// import ManagePasskeys from '@/theme/features/ManagePasskeys.vue';
// import ManageTwoFactor from '@/theme/features/ManageTwoFactor.vue';
// import type { Props as ManagePasskeysProps } from '@/theme/features/ManagePasskeys.vue';
// import type { Props as ManageTwoFactorProps } from '@/theme/features/ManageTwoFactor.vue';

type Props = {
    passwordRules: string;
};
// } & ManagePasskeysProps &
//     ManageTwoFactorProps;

const props = defineProps<Props>();
const { t } = useTranslations();
</script>

<template>
    <div>
        <Head :title="t('Security settings')" />

        <PageBreadcrumb :title="t('Security')" :parent="t('Settings')" />

        <BCard no-body class="rounded-4 mb-4">
            <BCardHeader class="border-0">
                <h4 class="card-title mb-1">{{ t('Update password') }}</h4>
                <p class="text-muted mb-0 fs-sm">
                    {{ t('Use a long, random password to stay secure') }}
                </p>
            </BCardHeader>
            <BCardBody>
                <Form
                    v-bind="SecurityController.update.form()"
                    :options="{ preserveScroll: true }"
                    reset-on-success
                    :reset-on-error="['password', 'password_confirmation']"
                    #default="{ errors, processing }"
                >
                    <div class="mb-3">
                        <label for="password" class="form-label">{{
                            t('New password')
                        }}</label>
                        <PasswordInput
                            id="password"
                            name="password"
                            autocomplete="new-password"
                            :passwordrules="props.passwordRules"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">
                            {{ t('Confirm password') }}
                        </label>
                        <PasswordInput
                            id="password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                            :passwordrules="props.passwordRules"
                        />
                        <InputError :message="errors.password_confirmation" />
                    </div>

                    <BButton
                        type="submit"
                        variant="primary"
                        :disabled="processing"
                        data-test="update-password-button"
                    >
                        {{ t('Save password') }}
                    </BButton>
                </Form>
            </BCardBody>
        </BCard>

        <!-- Two-factor authentication and Passkeys.
        <ManageTwoFactor
            :can-manage-two-factor="canManageTwoFactor"
            :requires-confirmation="requiresConfirmation"
            :two-factor-enabled="twoFactorEnabled"
        />

        <ManagePasskeys
            :can-manage-passkeys="canManagePasskeys"
            :passkeys="passkeys"
        />
        -->
    </div>
</template>
