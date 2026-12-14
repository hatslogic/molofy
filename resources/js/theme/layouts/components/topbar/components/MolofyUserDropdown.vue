<template>
    <div class="topbar-item nav-user">
        <BDropdown
            toggle-class="topbar-link"
            no-caret
            placement="bottom-end"
            offset="5"
        >
            <template #button-content>
                <img
                    src="/images/users/user-1.jpg"
                    width="32"
                    class="rounded-circle me-lg-2 d-flex"
                    alt="user"
                />
                <div class="d-lg-flex align-items-center gap-1 d-none">
                    <h5 class="my-0 text-truncate" style="max-width: 8rem">
                        {{ user?.name }}
                    </h5>
                    <Icon icon="arrow-down-s-line" class="align-middle" />
                </div>
            </template>
            <BDropdownHeader class="noti-title">
                <h6 class="text-overflow m-0">{{ user?.email }}</h6>
            </BDropdownHeader>

            <Link
                :href="profileEdit.url()"
                class="dropdown-item"
            >
                <Icon icon="user-line" class="me-1 fs-lg align-middle" />
                <span class="align-middle">{{ t('Profile') }}</span>
            </Link>

            <Link
                :href="securityEdit.url()"
                class="dropdown-item"
            >
                <Icon icon="shield-keyhole-line" class="me-1 fs-lg align-middle" />
                <span class="align-middle">{{ t('Security') }}</span>
            </Link>

            <BDropdownDivider />

            <Link
                :href="logout()"
                method="post"
                as="button"
                class="dropdown-item fw-semibold text-danger"
                data-test="logout-button"
            >
                <Icon icon="logout-box-line" class="me-1 fs-lg align-middle" />
                <span class="align-middle">{{ t('Log out') }}</span>
            </Link>
        </BDropdown>
    </div>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BDropdown, BDropdownDivider, BDropdownHeader } from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import { logout } from '@/routes';
import { edit as profileEdit } from '@/routes/profile';
import { edit as securityEdit } from '@/routes/security';

const page = usePage();
const { t } = useTranslations();

const user = computed(
    () => page.props.auth?.user as { name: string; email: string } | undefined,
);
</script>