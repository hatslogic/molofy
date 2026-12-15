<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { BButton, BCard, BCardBody, BModal } from 'bootstrap-vue-next';
import { ref, useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Modules/Auth/Http/Controllers/Settings/ProfileController';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import PasswordInput from '@/theme/components/PasswordInput.vue';

const { t } = useTranslations();
const showModal = ref(false);
const passwordInput = useTemplateRef('passwordInput');
</script>

<template>
    <BCard no-body class="rounded-4 border border-danger-subtle mt-4">
        <BCardBody>
            <h4 class="text-danger">{{ t('Delete account') }}</h4>
            <p class="text-muted">
                {{
                    t(
                        'Permanently delete your account and all associated data. This cannot be undone.',
                    )
                }}
            </p>
            <BButton
                variant="danger"
                data-test="delete-user-button"
                @click="showModal = true"
            >
                {{ t('Delete account') }}
            </BButton>
        </BCardBody>
    </BCard>

    <BModal
        v-model="showModal"
        title="Delete account"
        no-footer
        teleport-disabled
    >
        <Form
            v-bind="ProfileController.destroy.form()"
            reset-on-success
            :options="{ preserveScroll: true }"
            @error="() => passwordInput?.focus()"
            #default="{ errors, processing, reset, clearErrors }"
        >
            <p class="text-muted">
                {{
                    t(
                        'Enter your password to confirm you want to permanently delete your account.',
                    )
                }}
            </p>
            <label for="delete-password" class="form-label">{{
                t('Password')
            }}</label>
            <PasswordInput
                id="delete-password"
                ref="passwordInput"
                name="password"
                :placeholder="t('Password')"
            />
            <InputError :message="errors.password" class="mt-2" />

            <div class="d-flex justify-content-end gap-2 mt-4">
                <BButton
                    type="button"
                    variant="light"
                    @click="
                        clearErrors();
                        reset();
                        showModal = false;
                    "
                >
                    {{ t('Cancel') }}
                </BButton>
                <BButton type="submit" variant="danger" :disabled="processing">
                    {{ t('Delete account') }}
                </BButton>
            </div>
        </Form>
    </BModal>
</template>