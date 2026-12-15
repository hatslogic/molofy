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
import { computed, ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import AuthLogo from '@/theme/components/AuthLogo.vue';
import InputError from '@/theme/components/InputError.vue';
import { currentYear, META_DATA } from '@/theme/config/constants';
import { store } from '@/routes/two-factor/login';
import { login } from '@/routes';

const { t } = useTranslations();
const showRecoveryInput = ref(false);
const code = ref('');

const heading = computed(() =>
    showRecoveryInput.value ? t('Recovery code') : t('Two-factor verification'),
);

const description = computed(() =>
    showRecoveryInput.value
        ? t('Enter one of your emergency recovery codes.')
        : t('Enter the 6-digit code from your authenticator app.'),
);
</script>

<template>
    <Head :title="t('Two-factor authentication')" />

    <div class="auth-box overflow-hidden d-flex align-items-center">
        <BContainer>
            <BRow class="justify-content-center">
                <BCol cols="12" sm="8" md="6" xxl="4">
                    <div class="auth-brand text-center mb-4">
                        <AuthLogo />
                        <h4 class="fw-bold mt-3">{{ heading }}</h4>
                        <p class="text-muted w-lg-75 mx-auto">
                            {{ description }}
                        </p>
                    </div>

                    <BCard no-body class="p-4 rounded-4">
                        <Form
                            v-if="!showRecoveryInput"
                            v-bind="store.form()"
                            reset-on-error
                            @error="code = ''"
                            #default="{ errors, processing, clearErrors }"
                        >
                            <input type="hidden" name="code" :value="code" />
                            <label class="form-label">
                                {{ t('Authentication code') }}
                                <span class="text-danger">*</span>
                            </label>
                            <BFormInput
                                v-model="code"
                                maxlength="6"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                class="text-center mb-2"
                                v-focus
                            />
                            <InputError :message="errors.code" />

                            <div class="d-grid mt-3">
                                <BButton
                                    type="submit"
                                    variant="primary"
                                    class="fw-semibold py-2"
                                    :disabled="processing"
                                >
                                    {{ t('Continue') }}
                                </BButton>
                            </div>

                            <p class="text-center text-muted mt-3 mb-0 fs-sm">
                                <button
                                    type="button"
                                    class="btn btn-link p-0"
                                    @click="
                                        () => {
                                            showRecoveryInput = true;
                                            clearErrors();
                                            code = '';
                                        }
                                    "
                                >
                                    {{ t('Use a recovery code instead') }}
                                </button>
                            </p>
                        </Form>

                        <Form
                            v-else
                            v-bind="store.form()"
                            reset-on-error
                            #default="{ errors, processing, clearErrors }"
                        >
                            <label class="form-label">{{
                                t('Recovery code')
                            }}</label>
                            <BFormInput
                                name="recovery_code"
                                required
                                v-focus
                                class="mb-2"
                            />
                            <InputError :message="errors.recovery_code" />

                            <div class="d-grid mt-3">
                                <BButton
                                    type="submit"
                                    variant="primary"
                                    class="fw-semibold py-2"
                                    :disabled="processing"
                                >
                                    {{ t('Continue') }}
                                </BButton>
                            </div>

                            <p class="text-center text-muted mt-3 mb-0 fs-sm">
                                <button
                                    type="button"
                                    class="btn btn-link p-0"
                                    @click="
                                        () => {
                                            showRecoveryInput = false;
                                            clearErrors();
                                        }
                                    "
                                >
                                    {{ t('Use authentication code') }}
                                </button>
                            </p>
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
