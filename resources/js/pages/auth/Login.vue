<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import {
    BAlert,
    BButton,
    BCard,
    BCol,
    BContainer,
    BFormCheckbox,
    BFormInput,
    BRow,
} from 'bootstrap-vue-next';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import AuthLogo from '@/theme/components/AuthLogo.vue';
import { currentYear, META_DATA } from '@/theme/config/constants';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const { t } = useTranslations();
</script>

<template>
    <Head :title="t('Log in')" />

    <div class="auth-box overflow-hidden d-flex align-items-center">
        <BContainer>
            <BRow class="justify-content-center">
                <BCol cols="12" sm="8" md="6" xxl="4">
                    <div class="auth-brand text-center mb-4">
                        <AuthLogo />
                        <h4 class="fw-bold mt-3">{{ t('Welcome') }}</h4>
                        <p class="text-muted w-lg-75 mx-auto">
                            {{
                                t(
                                    'Let’s get you signed in. Enter your email and password to continue.',
                                )
                            }}
                        </p>
                    </div>

                    <BAlert v-if="status" show variant="success" class="mb-3">
                        {{ status }}
                    </BAlert>

                    <BCard no-body class="rounded-4 p-4">
                        <Form
                            v-bind="store.form()"
                            :reset-on-success="['password']"
                            #default="{ errors, processing }"
                        >
                            <div class="mb-3">
                                <label for="email" class="form-label">
                                    {{ t('Email address') }}
                                    <span class="text-danger">*</span>
                                </label>
                                <BFormInput
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    v-focus
                                    :tabindex="1"
                                    autocomplete="email"
                                    placeholder="you@example.com"
                                    :state="errors.email ? false : null"
                                />
                                <InputError :message="errors.email" />
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    {{ t('Password') }}
                                    <span class="text-danger">*</span>
                                </label>
                                <BFormInput
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    :tabindex="2"
                                    autocomplete="current-password"
                                    placeholder="••••••••"
                                    :state="errors.password ? false : null"
                                />
                                <InputError :message="errors.password" />
                            </div>

                            <div
                                class="d-flex justify-content-between align-items-center mb-3"
                            >
                                <BFormCheckbox
                                    id="remember"
                                    name="remember"
                                    :tabindex="3"
                                >
                                    {{ t('Keep me signed in') }}
                                </BFormCheckbox>

                                <Link
                                    v-if="canResetPassword"
                                    :href="request()"
                                    class="text-decoration-underline link-offset-3 text-muted"
                                    :tabindex="5"
                                >
                                    {{ t('Forgot Password?') }}
                                </Link>
                            </div>

                            <div class="d-grid">
                                <BButton
                                    type="submit"
                                    variant="primary"
                                    class="fw-semibold py-2"
                                    :tabindex="4"
                                    :disabled="processing"
                                    data-test="login-button"
                                >
                                    {{ t('Sign In') }}
                                </BButton>
                            </div>
                        </Form>
                    </BCard>

                    <p class="text-center text-muted mt-4 mb-0">
                        © {{ currentYear }} {{ META_DATA.name }} — by
                        <span class="fw-semibold">{{ META_DATA.author }}</span>
                    </p>
                </BCol>
            </BRow>
        </BContainer>
    </div>
</template>
