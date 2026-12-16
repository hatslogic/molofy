<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import {
    BButton,
    BCard,
    BCardBody,
    BCardHeader,
    BFormInput,
} from 'bootstrap-vue-next';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import LastUpdated from '@/theme/components/LastUpdated.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import BoatCancellationSettingController from '@/actions/App/Modules/Setting/Http/Controllers/BoatCancellationSettingController';
import type { CancellationSettingsPageProps } from '@/types/cancellation-settings';

const props = defineProps<CancellationSettingsPageProps>();

const page = usePage();
const { t } = useTranslations();

/**
 * Check whether the authenticated user has the given permission.
 */
const can = (permission: string): boolean =>
    page.props.auth.permissions.includes(permission);

const form = useForm({
    free_cancellation_hours: props.setting?.free_cancellation_hours ?? 24,
});

const rules = computed(() => [
    {
        icon: 'check-line',
        iconClass: 'bg-success-subtle text-success',
        title: t('Within the free cancellation period'),
        description: t('Full deposit refund.'),
    },
    {
        icon: 'information-line',
        iconClass: 'bg-primary-subtle text-primary',
        title: t('After the cancellation deadline / No-show'),
        description: t(
            'No refund by default, unless the administrator approves a justified exception.',
        ),
    },
]);

function submit(): void {
    if (!can('Settings Edit')) {
        return;
    }

    form.put(BoatCancellationSettingController.update.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <PageBreadcrumb
        :title="t('Cancellation Settings')"
        :subtitle="
            t(
                'Define the free cancellation window and default refund behaviour.',
            )
        "
    />

    <BCard no-body class="rounded-4 shadow-sm cancellation-settings-card">
        <BCardHeader class="border-0 pb-0">
            <h4 class="card-title mb-0">{{ t('Cancellation Settings') }}</h4>
        </BCardHeader>

        <BCardBody>
            <form @submit.prevent="submit">
                <div class="mb-2">
                    <label for="free-cancellation-hours" class="form-label">
                        {{ t('Free cancellation period') }}
                    </label>
                    <div class="input-group">
                        <BFormInput
                            id="free-cancellation-hours"
                            v-model="form.free_cancellation_hours"
                            type="number"
                            min="0"
                            max="8760"
                            step="1"
                            required
                        />
                        <span class="input-group-text">
                            {{ t('Hours before departure') }}
                        </span>
                    </div>
                    <InputError
                        :message="form.errors.free_cancellation_hours"
                    />
                </div>

                <div
                    v-for="rule in rules"
                    :key="rule.icon"
                    class="d-flex gap-2 align-items-start bg-body-tertiary border rounded-3 p-2 mb-2"
                >
                    <span class="avatar-sm flex-shrink-0">
                        <span
                            class="avatar-title rounded fs-lg"
                            :class="rule.iconClass"
                        >
                            <Icon :icon="rule.icon" />
                        </span>
                    </span>
                    <span>
                        <span class="fw-semibold d-block">{{
                            rule.title
                        }}</span>
                        <span class="text-muted small">
                            {{ rule.description }}
                        </span>
                    </span>
                </div>

                <div
                    class="alert bg-dark bg-opacity-10  p-2 d-flex gap-2 align-items-start mb-2"
                    role="alert"
                >
                    <span class="avatar-sm flex-shrink-0">
                        <span
                            class="avatar-title rounded fs-lg bg-primary-subtle text-primary"
                        >
                            <Icon icon="information-line" />
                        </span>
                    </span>
                    <span>
                        {{
                            t(
                                'Cancellations are processed manually by the administrator. Setting changes apply to new bookings only.',
                            )
                        }}
                    </span>
                </div>

                <BButton
                    v-if="can('Settings Edit')"
                    type="submit"
                    variant="primary"
                    class="w-100"
                    :disabled="form.processing"
                >
                    {{ t('Save settings') }}
                </BButton>

                <LastUpdated :setting="setting" />
            </form>
        </BCardBody>
    </BCard>
</template>

<style scoped>
.cancellation-settings-card {
    max-width: 640px;
}
</style>
