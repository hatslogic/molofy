<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import {
    BButton,
    BCard,
    BCardBody,
    BCardHeader,
    BCol,
    BFormInput,
    BRow,
} from 'bootstrap-vue-next';
import { computed, ref } from 'vue';
import ProfileController from '@/actions/App/Modules/Auth/Http/Controllers/Settings/ProfileController';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
// import DeleteUser from '@/theme/features/DeleteUser.vue';
import { send } from '@/routes/verification';
import type { ProfileEditPageProps } from '@/types/user';

const props = defineProps<ProfileEditPageProps>();

const page = usePage();
const { t } = useTranslations();

const user = computed(() => page.props.auth.user);
const firstName = ref(props.profile.first_name ?? '');
const lastName = ref(props.profile.last_name ?? '');
const email = ref(props.profile.email ?? '');
const phone = ref(props.profile.phone ?? '');
</script>

<template>
    <div>
        <Head :title="t('Profile settings')" />

        <PageBreadcrumb :title="t('Profile')" :parent="t('Settings')" />

        <BCard no-body class="rounded-4 mb-4">
            <BCardHeader class="border-0">
                <h4 class="card-title mb-1">{{ t('Profile information') }}</h4>
                <p class="text-muted mb-0 fs-sm">
                    {{ t('Update your name, email address and phone number') }}
                </p>
            </BCardHeader>
            <BCardBody>
                <Form
                    v-bind="ProfileController.update.form()"
                    #default="{ errors, processing }"
                >
                    <BRow class="g-3 mb-3">
                        <BCol md="6">
                            <label for="first_name" class="form-label">
                                {{ t('First name') }}
                                <span class="text-danger">*</span>
                            </label>
                            <BFormInput
                                id="first_name"
                                name="first_name"
                                v-model="firstName"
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
                                name="last_name"
                                v-model="lastName"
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
                                type="email"
                                name="email"
                                v-model="email"
                                required
                                autocomplete="username"
                            />
                            <InputError :message="errors.email" />
                        </BCol>

                        <BCol md="6">
                            <label for="phone" class="form-label">
                                {{ t('Phone') }}
                            </label>
                            <BFormInput
                                id="phone"
                                type="tel"
                                name="phone"
                                v-model="phone"
                                autocomplete="tel"
                            />
                            <InputError :message="errors.phone" />
                        </BCol>
                    </BRow>

                    <div
                        v-if="
                            page.props.mustVerifyEmail &&
                            !user?.email_verified_at
                        "
                        class="alert alert-warning"
                    >
                        {{ t('Your email is unverified.') }}
                        <Link
                            :href="send()"
                            method="post"
                            as="button"
                            class="btn btn-link p-0"
                        >
                            {{ t('Resend verification email') }}
                        </Link>
                    </div>

                    <BButton
                        type="submit"
                        variant="primary"
                        :disabled="processing"
                        data-test="update-profile-button"
                    >
                        {{ t('Save') }}
                    </BButton>
                </Form>
            </BCardBody>
        </BCard>

        <!-- <DeleteUser /> -->
    </div>
</template>
