<script setup lang="ts">
import { BCol, BFormInput, BRow } from 'bootstrap-vue-next';
import { ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import type { UserFormData } from '@/types/user';

type FormErrors = Partial<Record<string, string>>;

const props = withDefaults(
    defineProps<{
        user?: UserFormData | null;
        errors?: FormErrors;
        showInviteHint?: boolean;
    }>(),
    {
        user: null,
        errors: () => ({}),
        showInviteHint: false,
    },
);

const { t } = useTranslations();

const firstName = ref(props.user?.first_name ?? '');
const lastName = ref(props.user?.last_name ?? '');
const email = ref(props.user?.email ?? '');
const phone = ref(props.user?.phone ?? '');
const isActive = ref(props.user ? (props.user.is_active ? '1' : '0') : '1');

/**
 * Sync local fields when the edit user prop changes.
 */
watch(
    () => props.user,
    (user) => {
        firstName.value = user?.first_name ?? '';
        lastName.value = user?.last_name ?? '';
        email.value = user?.email ?? '';
        phone.value = user?.phone ?? '';
        isActive.value = user ? (user.is_active ? '1' : '0') : '1';
    },
);
</script>

<template>
    <BRow class="g-3">
        <BCol md="6">
            <label for="first_name" class="form-label">
                {{ t('First name') }}
                <span class="text-danger">*</span>
            </label>
            <BFormInput
                id="first_name"
                v-model="firstName"
                name="first_name"
                required
                autocomplete="given-name"
            />
            <InputError :message="errors.first_name" />
        </BCol>

        <BCol md="6">
            <label for="last_name" class="form-label">
                {{ t('Last name') }}
                <span class="text-danger">*</span>
            </label>
            <BFormInput
                id="last_name"
                v-model="lastName"
                name="last_name"
                required
                autocomplete="family-name"
            />
            <InputError :message="errors.last_name" />
        </BCol>

        <BCol md="6">
            <label for="email" class="form-label">
                {{ t('Email') }}
                <span class="text-danger">*</span>
            </label>
            <BFormInput
                id="email"
                v-model="email"
                name="email"
                type="email"
                required
                autocomplete="email"
            />
            <InputError :message="errors.email" />
        </BCol>

        <BCol md="6">
            <label for="phone" class="form-label">
                {{ t('Phone') }}
            </label>
            <BFormInput
                id="phone"
                v-model="phone"
                name="phone"
                type="tel"
                autocomplete="tel"
            />
            <InputError :message="errors.phone" />
        </BCol>

        <BCol md="6">
            <label for="is_active" class="form-label">
                {{ t('Status') }}
            </label>
            <select
                id="is_active"
                v-model="isActive"
                name="is_active"
                class="form-select"
            >
                <option value="1">
                    {{ t('Active') }}
                </option>
                <option value="0">
                    {{ t('Inactive') }}
                </option>
            </select>
            <InputError :message="errors.is_active" />
        </BCol>
    </BRow>

    <p v-if="showInviteHint" class="text-muted fs-sm mt-4 mb-0">
        {{
            t(
                'A password reset email will be sent so the user can set their password.',
            )
        }}
    </p>
</template>
