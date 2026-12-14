<script setup lang="ts">
import { BButton, BModal } from 'bootstrap-vue-next';
import { storeToRefs } from 'pinia';
import { computed } from 'vue';
import Icon from '@/theme/components/wrappers/Icon.vue';
import { useConfirmStore } from '@/theme/stores/confirm';

const store = useConfirmStore();
const { isOpen, options } = storeToRefs(store);

const isDanger = computed(() => options.value.variant === 'danger');

/**
 * Treat closing by backdrop, Escape or the close button as a cancel.
 */
const onToggle = (open: boolean): void => {
    if (!open) {
        store.settle(false);
    }
};
</script>

<template>
    <BModal :model-value="isOpen" centered lazy no-header no-footer size="sm" @update:model-value="onToggle">
        <div class="text-center p-2">
            <span class="avatar-lg d-inline-block mb-3">
                <span class="avatar-title rounded-circle fs-1" :class="isDanger
                        ? 'bg-danger-subtle text-danger'
                        : 'bg-warning-subtle text-warning'
                    ">
                    <Icon :icon="options.icon ?? 'alert-line'" />
                </span>
            </span>
            <h5 class="mb-2">{{ options.title }}</h5>
            <p v-if="options.message" class="text-muted mb-4">
                {{ options.message }}
            </p>
            <div class="d-flex justify-content-center gap-2">
                <BButton variant="light" @click="store.settle(false)">
                    {{ options.cancelText }}
                </BButton>
                <BButton :variant="isDanger ? 'danger' : 'primary'" @click="store.settle(true)">
                    {{ options.confirmText }}
                </BButton>
            </div>
        </div>
    </BModal>
</template>
