<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import {
    BButton,
    BCard,
    BCol,
    BContainer,
    BFormInput,
    BRow,
} from 'bootstrap-vue-next';
import { useTranslations } from '@/composables/useTranslations';
import AuthLogo from '@/theme/components/AuthLogo.vue';
import InputError from '@/theme/components/InputError.vue';
import PasswordInput from '@/theme/components/PasswordInput.vue';
import { currentYear, META_DATA } from '@/theme/config/constants';
import { update } from '@/routes/password';
import { login } from '@/routes';

defineProps<{
    email: string;
    token: string;
}>();

const { t } = useTranslations();
</script>

<template>
    <Head :title="t('Reset password')" />

    <div class="auth-box overflow-hidden d-flex align-items-center">
        <BContainer>
            <BRow class="justify-content-center">
                <BCol cols="12" sm="8" md="6" xxl="4">
                    <div class="auth-brand text-center mb-4">
                        <AuthLogo />
                        <h4 class="fw-bold mt-3">{{ t('Reset password') }}</h4>
                        <p class="text-muted w-lg-75 mx-auto">
                            {{ t('Choose a new password for your account.') }}
                        </p>
                    </div>

                    <BCard no-body class="p-4 rounded-4">
                        <Form
                            v-bind="update.form()"
                            #default="{ errors, processing }"
                        >
                            <input type="hidden" name="token" :value="token" />
                            <input type="hidden" name="email" :value="email" />

                            <div class="mb-3">
                                <label for="email-display" class="form-label">
                                    {{ t('Email') }}
                                </label>
                                <BFormInput
                                    id="email-display"
                                    type="email"
                                    :model-value="email"
                                    disabled
                                />
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    {{ t('Password') }}
                                    <span class="text-danger">*</span>
                                </label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    v-focus
                                    autocomplete="new-password"
                                />
                                <InputError :message="errors.password" />
                            </div>

                            <div class="mb-3">
                                <label
                                    for="password_confirmation"
                                    class="form-label"
                                >
                                    {{ t('Confirm password') }}
                                    <span class="text-danger">*</span>
                                </label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    required
                                    autocomplete="new-password"
                                />
                                <InputError
                                    :message="errors.password_confirmation"
                                />
                            </div>

                            <div class="d-grid">
                                <BButton
                                    type="submit"
                                    variant="primary"
                                    class="fw-semibold py-2"
                                    :disabled="processing"
                                >
                                    {{ t('Reset password') }}
                                </BButton>
                            </div>
                        </Form>

                        <p class="text-muted text-center mt-4 mb-0">
                            <Link
                                :href="login()"
                                class="text-decoration-underline link-offset-3 fw-semibold"
                            >
                                {{ t('Back to sign in') }}
                            </Link>
                        </p>
                    </BCard>

                    <p class="text-center text-muted mt-4 mb-0">
                        © {{ currentYear }} {{ META_DATA.name }}
                    </p>
                </BCol>
            </BRow>
        </BContainer>
    </div>
</template>
