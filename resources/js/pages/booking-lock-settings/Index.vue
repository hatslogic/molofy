<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    BAlert,
    BButton,
    BCard,
    BCardBody,
    BCardHeader,
    BFormInput,
} from 'bootstrap-vue-next';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import LastUpdated from '@/theme/components/LastUpdated.vue';
import PageBreadcrumb from '@/theme/components/PageBreadcrumb.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import BoatBookingLockSettingController from '@/actions/App/Modules/Setting/Http/Controllers/BoatBookingLockSettingController';
import type { BookingLockSettingsPageProps } from '@/types/booking-lock-settings';

const props = defineProps<BookingLockSettingsPageProps>();

const { t } = useTranslations();

const form = useForm({
    lock_days_before: props.setting.lock_days_before,
    lock_time: props.setting.lock_time,
    timezone: props.setting.timezone,
});

function submit(): void {
    form.put(BoatBookingLockSettingController.update.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <PageBreadcrumb
        :title="t('Booking Lock Settings')"
        :description="
            t(
                'Close bookings for a departure day at a chosen time, optionally days earlier.',
            )
        "
    />

    <BCard no-body class="rounded-4 shadow-sm booking-lock-settings-card">
        <BCardHeader class="border-0 pb-0">
            <h4 class="card-title mb-0">{{ t('Booking Lock Settings') }}</h4>
        </BCardHeader>

        <BCardBody>
            <form @submit.prevent="submit">
                <div class="mb-3">
                    <label for="lock-days-before" class="form-label">
                        {{ t('Days before departure day') }}
                    </label>
                    <div class="input-group">
                        <BFormInput
                            id="lock-days-before"
                            v-model="form.lock_days_before"
                            type="number"
                            min="0"
                            max="365"
                            step="1"
                            required
                        />
                        <span class="input-group-text">{{ t('Days') }}</span>
                    </div>
                    <InputError :message="form.errors.lock_days_before" />
                </div>

                <div class="mb-3">
                    <label for="lock-time" class="form-label">
                        {{ t('Lock time') }}
                    </label>
                    <BFormInput
                        id="lock-time"
                        v-model="form.lock_time"
                        type="time"
                        required
                    />
                    <InputError :message="form.errors.lock_time" />
                </div>

                <div class="mb-3">
                    <label for="timezone" class="form-label">
                        {{ t('Timezone') }}
                    </label>
                    <BFormInput
                        id="timezone"
                        v-model="form.timezone"
                        type="text"
                        required
                    />
                    <InputError :message="form.errors.timezone" />
                </div>

                <BAlert show variant="light" class="border mb-4 d-flex gap-2">
                    <Icon
                        icon="information-line"
                        class="text-muted flex-shrink-0 mt-1"
                    />
                    <span class="text-muted">
                        {{
                            t(
                                'Example: 2 days and 00:00 locks a 16 Dec departure from 14 Dec 00:00. Use 0 days for same-day lock at the lock time.',
                            )
                        }}
                    </span>
                </BAlert>

                <BButton
                    type="submit"
                    class="w-100 btn-booking-lock-save"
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
.booking-lock-settings-card {
    max-width: 640px;
}

.btn-booking-lock-save {
    --bs-btn-color: #fff;
    --bs-btn-bg: #c4a04a;
    --bs-btn-border-color: #c4a04a;
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: #b08f3e;
    --bs-btn-hover-border-color: #b08f3e;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #9c7e35;
    --bs-btn-active-border-color: #9c7e35;
    --bs-btn-disabled-color: #fff;
    --bs-btn-disabled-bg: #c4a04a;
    --bs-btn-disabled-border-color: #c4a04a;
}
</style>
