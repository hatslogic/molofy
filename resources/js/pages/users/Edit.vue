<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { BButton, BCard, BCardBody, BCardHeader } from 'bootstrap-vue-next';
import UserController from '@/actions/App/Modules/User/Http/Controllers/UserController';
import { useTranslations } from '@/composables/useTranslations';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import UserForm from '@/pages/users/Form.vue';
import type { UserEditPageProps } from '@/types/user';

const props = defineProps<UserEditPageProps>();

const { t } = useTranslations();
</script>

<template>
    <div>
        <Head :title="t('Edit user')" />
        <PageBreadcrumb
            :title="t('Edit user')"
            :subtitle="t('Update the details and status of this user.')"
            :parent="t('Users')"
            :parent-url="UserController.index.url()"
        />

        <Form
            id="edit-user-form"
            :action="UserController.update(props.user.id)"
            #default="{ errors, processing }"
        >
            <BCard no-body>
                <BCardHeader class="border-light">
                    <h4 class="card-title mb-0">{{ t('Edit user') }}</h4>
                </BCardHeader>

                <BCardBody class="p-4">
                    <UserForm :user="props.user" :errors="errors" />

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-4">
                        <BButton
                            type="submit"
                            variant="primary"
                            :disabled="processing"
                        >
                            <Icon icon="save-line" class="me-1" />
                            {{ t('Save changes') }}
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
