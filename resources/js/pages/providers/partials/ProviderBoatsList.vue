<script setup lang="ts">
import { BButton } from 'bootstrap-vue-next';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type { ProviderBoat, ProviderListItem } from '@/types/provider';

defineProps<{
    provider: ProviderListItem;
    canEditBoats: boolean;
}>();

const emit = defineEmits<{
    'edit-boat': [provider: ProviderListItem, boat: ProviderBoat];
}>();

const { t } = useTranslations();

/**
 * Format the experience time range as HH:MM–HH:MM, or a dash when unset.
 */
const timeRange = (
    departure: string | null,
    returning: string | null,
): string => (departure && returning ? `${departure}–${returning}` : '—');

/**
 * Describe the boat type and guest capacity on one line.
 */
const boatSubtitle = (boat: ProviderBoat): string =>
    `${boat.boat_type} · ${t('Up to :count guests', { count: boat.max_capacity })}`;
</script>

<template>
    <div>
        <div class="text-uppercase text-muted fs-xs fw-semibold mb-2">
            {{ t('Boats & experiences') }}
        </div>

        <p
            v-if="provider.boats.length === 0"
            class="text-muted fs-sm mb-0 py-2"
        >
            {{ t('No boats found.') }}
        </p>

        <div
            v-for="boat in provider.boats"
            :key="boat.id"
            class="border rounded-3 p-2 mb-2 bg-body"
        >
            <div
                class="d-flex align-items-center justify-content-between gap-2"
            >
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar-sm">
                        <span
                            class="avatar-title bg-warning-subtle text-warning rounded"
                        >
                            <Icon icon="sailboat-line" class="fs-lg" />
                        </span>
                    </span>
                    <div>
                        <div class="fw-semibold">
                            {{ boat.name }}
                            <span
                                v-if="!boat.is_active"
                                class="badge badge-label bg-danger-subtle text-danger ms-1"
                            >
                                {{ t('Inactive') }}
                            </span>
                        </div>
                        <span class="text-muted fs-xs">{{
                            boatSubtitle(boat)
                        }}</span>
                    </div>
                </div>
                <BButton
                    v-if="canEditBoats"
                    variant="light"
                    size="sm"
                    class="btn-icon text-warning"
                    :title="t('Edit boat experiences')"
                    :aria-label="t('Edit boat experiences')"
                    @click="emit('edit-boat', provider, boat)"
                >
                    <Icon icon="edit-line" class="fs-lg" />
                </BButton>
            </div>

            <div
                v-for="experience in boat.experiences"
                :key="experience.id"
                class="d-flex align-items-center justify-content-between gap-2 border rounded-2 px-2 py-1 mt-2"
            >
                <div>
                    <div class="fs-sm">
                        {{ experience.title }}
                        <span
                            v-if="!experience.is_active"
                            class="badge badge-label bg-danger-subtle text-danger ms-1"
                        >
                            {{ t('Inactive') }}
                        </span>
                    </div>
                    <span class="text-warning fs-xs">{{
                        t('Online limit :count', {
                            count: boat.online_seat_limit,
                        })
                    }}</span>
                </div>
                <span class="text-muted fs-xs text-nowrap">
                    {{
                        timeRange(
                            experience.default_departure_time,
                            experience.default_return_time,
                        )
                    }}
                </span>
            </div>
        </div>
    </div>
</template>
