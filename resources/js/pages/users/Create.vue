<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { BButton, BCard, BCardBody, BCardHeader } from 'bootstrap-vue-next';
import UserController from '@/actions/App/Modules/User/Http/Controllers/UserController';
import { useTranslations } from '@/composables/useTranslations';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import UserForm from '@/pages/users/Form.vue';

const { t } = useTranslations();
</script>

<template>
    <div>
        <Head :title="t('Create user')" />
        <PageBreadcrumb
            :title="t('Create user')"
            :subtitle="
                t('Add a new user and send them a password reset email.')
            "
            :parent="t('Users')"
            :parent-url="UserController.index.url()"
        />

        <Form
            id="create-user-form"
            v-bind="UserController.store.form()"
            #default="{ errors, processing }"
        >
            <BCard no-body>
                <BCardHeader class="border-light">
                    <h4 class="card-title mb-0">{{ t('Create user') }}</h4>
                </BCardHeader>

                <BCardBody class="p-4">
                    <UserForm :errors="errors" show-invite-hint />

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-4">
                        <BButton
                            type="submit"
                            variant="primary"
                            :disabled="processing"
                        >
                            <Icon icon="user-add-line" class="me-1" />
                            {{ t('Create user') }}
                        </BButton>
                        <Link
                            :href="UserController.index.url()"
                            class="btn btn-light"
                        >
                            <Icon icon="arrow-left-line" class="me-1" />
                            {{ t('Back to users') }}
                        </Link>
                    </div>
                </BCardBody>
            </BCard>
        </Form>
    </div>
</template>
