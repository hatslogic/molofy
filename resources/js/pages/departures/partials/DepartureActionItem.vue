<script setup lang="ts">
import { BAccordionItem, BButton } from 'bootstrap-vue-next';
import { useTranslations } from '@/composables/useTranslations';
import Icon from '@/theme/components/wrappers/Icon.vue';
import type {
    DepartureActionItemEmits,
    DepartureActionItemProps,
} from '@/types/departures';

defineProps<DepartureActionItemProps>();
const emit = defineEmits<DepartureActionItemEmits>();

const open = defineModel<boolean>({ default: false });

const { t } = useTranslations();
</script>

<template>
    <div v-if="plain">
        <h6 class="mb-3">{{ title }}</h6>
        <form @submit.prevent="emit('submit')">
            <slot />

            <div class="d-flex justify-content-end gap-2 border-top pt-3 mt-3">
                <BButton
                    variant="light"
                    :disabled="processing"
                    @click="emit('cancel')"
                >
                    {{ t('Cancel') }}
                </BButton>
                <BButton
                    type="submit"
                    :variant="variant === 'danger' ? 'danger' : undefined"
                    :class="{ 'btn-departure-save': variant !== 'danger' }"
                    :disabled="processing || disabled"
                >
                    {{ submitLabel }}
                </BButton>
            </div>
        </form>
    </div>

    <BAccordionItem
        v-else
        v-model="open"
        class="border rounded-3 overflow-hidden"
    >
        <template #title>
            <span
                class="d-flex align-items-center gap-3"
                :class="{ 'text-danger': variant === 'danger' }"
            >
                <span class="avatar-sm flex-shrink-0">
                    <span
                        class="avatar-title rounded-3"
                        :class="`bg-${variant}-subtle text-${variant}`"
                    >
                        <Icon :icon="icon" class="fs-lg" />
                    </span>
                </span>
                {{ title }}
            </span>
        </template>

        <form @submit.prevent="emit('submit')">
            <slot />

            <div class="d-flex justify-content-end gap-2 border-top pt-3 mt-3">
                <BButton
                    variant="light"
                    :disabled="processing"
                    @click="emit('cancel')"
                >
                    {{ t('Cancel') }}
                </BButton>
                <BButton
                    type="submit"
                    :variant="variant === 'danger' ? 'danger' : undefined"
                    :class="{ 'btn-departure-save': variant !== 'danger' }"
                    :disabled="processing || disabled"
                >
                    {{ submitLabel }}
                </BButton>
            </div>
        </form>
    </BAccordionItem>
</template>
