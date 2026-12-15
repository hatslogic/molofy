<script setup lang="ts">
import { usePasskeyRegister } from '@laravel/passkeys/vue';
import { BButton, BFormInput } from 'bootstrap-vue-next';
import { ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';

const { t } = useTranslations();

const emit = defineEmits<{
    success: [];
}>();

const getDefaultPasskeyName = () => {
    const ua = navigator.userAgent;

    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    const os = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    return [browser, os].filter(Boolean).join(' on ') || '';
};

const name = ref(getDefaultPasskeyName());
const showForm = ref(false);

const { register, isLoading, error, isSupported } = usePasskeyRegister({
    onSuccess: () => {
        name.value = '';
        showForm.value = false;
        emit('success');
    },
});

const handleSubmit = async (event: Event) => {
    event.preventDefault();

    if (!name.value.trim()) {
        return;
    }

    await register(name.value);
};
</script>

<template>
    <p v-if="!isSupported" class="text-muted mb-0">
        {{ t('Passkeys are not supported in this browser.') }}
    </p>

    <BButton
        v-else-if="!showForm"
        variant="outline-primary"
        @click="showForm = true"
    >
        {{ t('Add passkey') }}
    </BButton>

    <form v-else class="border rounded-4 p-3" @submit="handleSubmit">
        <label for="passkey-name" class="form-label">{{
            t('Passkey name')
        }}</label>
        <BFormInput
            id="passkey-name"
            v-model="name"
            v-focus
            :placeholder="t('e.g., MacBook Pro, iPhone')"
            class="mb-2"
        />
        <p class="text-muted fs-sm mb-3">
            {{ t('A name helps you identify this passkey later.') }}
        </p>

        <InputError v-if="error" :message="error" class="mb-2" />

        <div class="d-flex gap-2">
            <BButton
                type="submit"
                variant="primary"
                :disabled="isLoading || !name.trim()"
            >
                {{ isLoading ? t('Registering...') : t('Register passkey') }}
            </BButton>
            <BButton
                type="button"
                variant="light"
                @click="
                    showForm = false;
                    name = '';
                "
            >
                {{ t('Cancel') }}
            </BButton>
        </div>
    </form>
</template>