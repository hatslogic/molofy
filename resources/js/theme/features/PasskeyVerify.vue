<script setup lang="ts">
import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { usePasskeyVerify } from '@laravel/passkeys/vue';
import { BButton } from 'bootstrap-vue-next';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';

type Props = {
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    label?: string;
    loadingLabel?: string;
    separator?: string;
};

const props = defineProps<Props>();
const { t } = useTranslations();

const { verify, isLoading, error, isSupported } = usePasskeyVerify({
    ...(props.routes
        ? {
              routes: {
                  options: props.routes.options.url,
                  submit: props.routes.submit.url,
              },
          }
        : {}),
    onSuccess: (response) => {
        router.visit(response.redirect ?? '/dashboard');
    },
});
</script>

<template>
    <div v-if="isSupported" class="mb-4">
        <BButton
            type="button"
            variant="outline-primary"
            class="w-100 fw-semibold py-2"
            :disabled="isLoading"
            @click="verify"
        >
            <Icon v-if="!isLoading" icon="key-2-line" class="me-1" />
            {{
                isLoading
                    ? (props.loadingLabel ?? t('Authenticating...'))
                    : (props.label ?? t('Sign in with a passkey'))
            }}
        </BButton>

        <div v-if="error" class="mt-2 text-center">
            <InputError :message="error" />
        </div>

        <div class="position-relative my-4 text-center">
            <hr class="text-muted" />
            <span
                class="position-absolute top-50 start-50 translate-middle bg-body px-2 text-muted text-uppercase fs-xs"
            >
                {{ props.separator ?? t('Or continue with email') }}
            </span>
        </div>
    </div>
</template>