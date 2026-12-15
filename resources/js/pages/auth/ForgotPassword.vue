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
import { currentYear, META_DATA } from '@/theme/config/constants';
import { email } from '@/routes/password';
import { login } from '@/routes';

defineProps<{
    status?: string;
}>();

const { t } = useTranslations();
</script>

<template>
    <Head :title="t('Forgot password')" />

    <div class="auth-box overflow-hidden d-flex align-items-center">
        <BContainer>
            <BRow class="justify-content-center">
                <BCol cols="12" sm="8" md="6" xxl="4">
                    <div class="auth-brand text-center mb-4">
                        <AuthLogo />
                        <h4 class="fw-bold mt-3">
                            {{ t('Forgot password?') }}
                        </h4>
                        <p class="text-muted w-lg-75 mx-auto">
                            {{
                                t(
                                    'Enter your email and we will send a reset link.',
                                )
                            }}
                        </p>
                    </div>

                    <BAlert v-if="status" show variant="success" class="mb-3">
                        {{ status }}
                    </BAlert>

                    <BCard no-body class="p-4 rounded-4">
                        <Form
                            v-bind="email.form()"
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
                                    autocomplete="email"
                                    placeholder="you@example.com"
                                />
                                <InputError :message="errors.email" />
                            </div>

                            <div class="d-grid">
                                <BButton
                                    type="submit"
                                    variant="primary"
                                    class="fw-semibold py-2"
                                    :disabled="processing"
                                >
                                    {{ t('Send reset link') }}
                                </BButton>
                            </div>
                        </Form>

                        <p class="text-muted text-center mt-4 mb-0">
                            {{ t('Return to') }}
                            <Link
                                :href="login()"
                                class="text-decoration-underline link-offset-3 fw-semibold"
                            >
                                {{ t('Sign in') }}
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
