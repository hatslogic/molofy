<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { BAccordion, BFormInput, BFormTextarea } from 'bootstrap-vue-next';
import { computed, ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import InputError from '@/theme/components/InputError.vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import {
    close,
    reopen,
    updateSeatLimit,
} from '@/actions/App/Modules/Experience/Http/Controllers/DepartureController';
import type { DepartureActionsProps } from '@/types/departures';
import DepartureActionItem from './DepartureActionItem.vue';

const props = defineProps<DepartureActionsProps>();

const page = usePage();
const { t } = useTranslations();

/**
 * Check whether the authenticated user has the given permission.
 */
const can = (permission: string): boolean =>
    page.props.auth.permissions.includes(permission);

const canCancelBookings = computed(() => can('Bookings Cancel'));

const isAdjustOpen = ref(false);
const isCloseOpen = ref(false);
const isReopenOpen = ref(false);

const form = useForm({ seat_limit: props.departure.seat_limit });
const closeForm = useForm({
    cancel_bookings: false,
    closure_reason: '',
});
const reopenForm = useForm<{ departure?: string }>({});

const adjustBlockedReason = computed(() => {
    if (props.departure.can_adjust) {
        return '';
    }

    return props.departure.date_reached
        ? t(
              'Assigned places cannot be changed once the departure date is reached.',
          )
        : t(
              'Assigned places can be changed only while this departure is open.',
          );
});

const closeBlockedReason = computed(() => {
    if (props.departure.date_reached) {
        return t(
            'This departure cannot be closed once the departure date is reached.',
        );
    }

    return props.departure.can_cancel_bookings
        ? ''
        : t(
              'Guests have checked in. Bookings can no longer be cancelled or refunded.',
          );
});

/**
 * Save the assigned places and close the panel on success.
 */
function save(): void {
    if (!props.departure.can_adjust) {
        return;
    }

    form.patch(updateSeatLimit.url(props.departure.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults({ seat_limit: form.seat_limit });
            isAdjustOpen.value = false;
        },
    });
}

/**
 * Discard the edit and close the panel.
 */
function cancelAdjust(): void {
    form.reset();
    form.clearErrors();
    isAdjustOpen.value = false;
}

/**
 * Close the departure, cancelling its bookings when the box is ticked.
 */
function closeDeparture(): void {
    if (props.departure.date_reached) {
        return;
    }

    if (!props.departure.can_cancel_bookings || !canCancelBookings.value) {
        closeForm.cancel_bookings = false;
    }

    closeForm.post(close.url(props.departure.id), {
        preserveScroll: true,
        onSuccess: () => {
            isCloseOpen.value = false;
        },
    });
}

/**
 * Discard the closing choice and close the panel.
 */
function cancelClose(): void {
    closeForm.reset();
    closeForm.clearErrors();
    isCloseOpen.value = false;
}

/**
 * Reopen the closed departure and close the panel on success.
 */
function reopenDeparture(): void {
    if (!props.departure.can_reopen) {
        return;
    }

    reopenForm.post(reopen.url(props.departure.id), {
        preserveScroll: true,
        onSuccess: () => {
            isReopenOpen.value = false;
        },
    });
}
</script>

<template>
    <div v-if="can('Departures Edit')">
        <h6 class="mb-3">{{ t('Departure Actions') }}</h6>
        <BAccordion free flush class="d-grid gap-2">
            <DepartureActionItem
                v-model="isAdjustOpen"
                :title="t('Adjust Available Spaces')"
                icon="equalizer-line"
                variant="warning"
                :submit-label="t('Save Assignment')"
                :processing="form.processing"
                :disabled="!departure.can_adjust"
                @submit="save"
                @cancel="cancelAdjust"
            >
                <BAlert
                    v-if="adjustBlockedReason"
                    show
                    variant="warning"
                    class="d-flex gap-2 align-items-start"
                >
                    <Icon
                        icon="error-warning-line"
                        class="flex-shrink-0 mt-1"
                    />
                    <span>{{ adjustBlockedReason }}</span>
                </BAlert>
                <p class="text-muted fs-sm">
                    {{
                        t(
                            'Availability starts at the online limit of the experience ({online} places). You must not fall below the number of sold or reserved places ({taken}) or exceed the boat capacity ({capacity}).',
                            {
                                online: departure.seat_limit,
                                taken: departure.booked + departure.held,
                                capacity: departure.boat_capacity,
                            },
                        )
                    }}
                </p>

                <label for="assigned-places" class="form-label fs-sm">
                    {{ t('Assigned Places') }} *
                </label>
                <BFormInput
                    id="assigned-places"
                    v-model.number="form.seat_limit"
                    type="number"
                    min="0"
                    :max="departure.boat_capacity"
                    step="1"
                    required
                    :disabled="!departure.can_adjust"
                    :state="form.errors.seat_limit ? false : null"
                />
                <InputError :message="form.errors.seat_limit" />
            </DepartureActionItem>

            <DepartureActionItem
                v-if="departure.status === 'closed'"
                v-model="isReopenOpen"
                :title="t('Reopen Departure')"
                icon="check-line"
                variant="warning"
                :submit-label="t('Reopen Departure')"
                :processing="reopenForm.processing"
                :disabled="!departure.can_reopen"
                @submit="reopenDeparture"
                @cancel="isReopenOpen = false"
            >
                <p v-if="departure.can_reopen" class="text-muted fs-sm mb-0">
                    {{
                        t(
                            'Reopen this exit so guests can rebook any remaining seats.',
                        )
                    }}
                </p>
                <BAlert
                    v-else
                    show
                    variant="warning"
                    class="d-flex gap-2 align-items-start mb-0"
                >
                    <Icon
                        icon="error-warning-line"
                        class="flex-shrink-0 mt-1"
                    />
                    <span>
                        {{
                            t(
                                'This departure cannot be reopened once the departure date is reached.',
                            )
                        }}
                    </span>
                </BAlert>
                <InputError :message="reopenForm.errors.departure" />
            </DepartureActionItem>

            <DepartureActionItem
                v-else
                v-model="isCloseOpen"
                :title="t('Close Departure')"
                icon="calendar-close-line"
                variant="danger"
                :submit-label="t('Close Departure')"
                :processing="closeForm.processing"
                :disabled="departure.date_reached"
                @submit="closeDeparture"
                @cancel="cancelClose"
            >
                <BAlert
                    v-if="closeBlockedReason"
                    show
                    variant="warning"
                    class="d-flex gap-2 align-items-start"
                >
                    <Icon
                        icon="error-warning-line"
                        class="flex-shrink-0 mt-1"
                    />
                    <span>{{ closeBlockedReason }}</span>
                </BAlert>

                <template
                    v-if="!departure.date_reached && departure.booked > 0"
                >
                    <BAlert
                        show
                        variant="warning"
                        class="d-flex gap-2 align-items-start"
                    >
                        <Icon
                            icon="error-warning-line"
                            class="flex-shrink-0 mt-1"
                        />
                        <span>
                            <strong class="d-block">
                                {{
                                    t(
                                        'This departure has {count} confirmed booking places.',
                                        { count: departure.booked },
                                    )
                                }}
                            </strong>
                            {{
                                t(
                                    'When closing, the administrator can cancel and refund affected bookings in one step.',
                                )
                            }}
                        </span>
                    </BAlert>

                    <template v-if="canCancelBookings">
                        <BFormCheckbox
                            v-model="closeForm.cancel_bookings"
                            class="fs-sm"
                            :disabled="!departure.can_cancel_bookings"
                        >
                            {{
                                t(
                                    'Affected bookings will be cancelled and refunded upon closing of this departure.',
                                )
                            }}
                        </BFormCheckbox>
                        <p class="text-muted fs-xs mt-2 mb-0">
                            {{
                                t(
                                    'If you leave this disabled, you can refund individual bookings later in the booking list below.',
                                )
                            }}
                        </p>
                    </template>
                </template>
                <p
                    v-else-if="!departure.date_reached"
                    class="text-muted fs-sm mb-0"
                >
                    {{
                        t('No bookings are affected by closing this departure.')
                    }}
                </p>

                <template v-if="!departure.date_reached">
                    <InputError :message="closeForm.errors.cancel_bookings" />

                    <label for="closure-reason" class="form-label fs-sm mt-3">
                        {{ t('Closure Reason') }} *
                    </label>
                    <BFormTextarea
                        id="closure-reason"
                        v-model="closeForm.closure_reason"
                        rows="2"
                        maxlength="1000"
                        required
                        :placeholder="t('Why Is This Departure Being Closed?')"
                        :state="closeForm.errors.closure_reason ? false : null"
                    />
                    <InputError :message="closeForm.errors.closure_reason" />
                </template>
            </DepartureActionItem>
        </BAccordion>
    </div>
</template>
