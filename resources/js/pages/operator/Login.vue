<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import {
    BButton,
    BCard,
    BCol,
    BContainer,
    BFormInput,
    BRow,
} from 'bootstrap-vue-next';
import { login as submitLogin } from '@/actions/App/Modules/Provider/Http/Controllers/OperatorAuthController';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import AuthLogo from '@/theme/components/AuthLogo.vue';
import { currentYear, META_DATA } from '@/theme/config/constants';
import ThemeAuthLayout from '@/theme/layouts/ThemeAuthLayout.vue';
import type { OperatorLoginPageProps } from '@/types/operator';

defineOptions({ layout: ThemeAuthLayout });

const props = defineProps<OperatorLoginPageProps>();

const { t } = useTranslations();
</script>

<template>
    <div class="auth-box overflow-hidden d-flex align-items-center">
        <Head :title="t('Operator Sign In')" />

        <BContainer>
            <BRow class="justify-content-center">
                <BCol cols="12" sm="8" md="6" xxl="4">
                    <div class="auth-brand text-center mb-4">
                        <AuthLogo />
                        <h4 class="fw-bold mt-3">
                            {{ t('Operator Sign In') }}
                        </h4>
                        <p class="text-muted w-lg-75 mx-auto">
                            {{
                                t(
                                    'Enter the PIN shared with {company} to open the boarding portal.',
                                    { company: props.companyName },
                                )
                            }}
                        </p>
                    </div>

                    <BCard no-body class="rounded-4 p-4">
                        <Form
                            v-bind="submitLogin.form(props.scanKey)"
                            #default="{ errors, processing }"
                        >
                            <div class="mb-3">
                                <label for="pin" class="form-label">
                                    {{ t('PIN') }}
                                    <span class="text-danger">*</span>
                                </label>
                                <BFormInput
                                    id="pin"
                                    type="password"
                                    name="pin"
                                    required
                                    v-focus
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    :maxlength="props.pinLength"
                                    :placeholder="
                                        t('Enter {count}-digit PIN', {
                                            count: props.pinLength,
                                        })
                                    "
                                    :state="errors.pin ? false : null"
                                />
                                <InputError :message="errors.pin" />
                            </div>

                            <div class="d-grid">
                                <BButton
                                    type="submit"
                                    variant="primary"
                                    class="fw-semibold py-2"
                                    :disabled="processing"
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
