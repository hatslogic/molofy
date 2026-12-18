<script setup lang="ts">
import { ref, useId } from 'vue'
import { BCollapse } from 'bootstrap-vue-next'
import Icon from '@/theme/components/wrappers/Icon.vue'

const props = withDefaults(defineProps<{
    title: string
    icon: string
    iconClass?: string
    subtitle?: string
    onHeaderClick?: () => void
    expandable?: boolean
}>(), {
    expandable: true,
    iconClass: 'bg-primary-subtle text-primary',
})

const open = ref(false)
const contentId = `booking-action-${useId()}`

function handleHeaderClick() {
    if (!props.expandable) {
        props.onHeaderClick?.()
        return
    }

    open.value = !open.value
}
</script>

<template>
    <div class="card border mb-3">
        <div class="card-body">
            <button
                type="button"
                class="btn btn-link link-reset d-flex align-items-center gap-3 w-100 text-start p-0"
                :aria-expanded="expandable ? open : undefined"
                :aria-controls="expandable ? contentId : undefined"
                @click="handleHeaderClick"
            >
                <span class="avatar-md" aria-hidden="true">
                    <span class="avatar-title rounded" :class="iconClass">
                        <Icon :icon="icon" class="fs-xl" />
                    </span>
                </span>

                <span class="flex-grow-1">
                    <span class="fw-semibold d-block">{{ title }}</span>
                    <span v-if="subtitle" class="text-muted small">{{ subtitle }}</span>
                </span>

                <Icon
                    v-if="expandable"
                    icon="arrow-down-s-line"
                    class="accordion-chevron"
                    :class="{ 'is-open': open }"
                    aria-hidden="true"
                />
            </button>

            <BCollapse v-if="expandable" v-model="open">
                <div :id="contentId" class="border-top border-dashed mt-3 pt-3">
                    <slot />
                </div>
            </BCollapse>
        </div>
    </div>
</template>

<style scoped lang="scss">
.accordion-chevron {
    font-size: 1.25rem;
    color: var(--theme-secondary-color);
    transition: transform 0.2s ease;
}

.accordion-chevron.is-open {
    transform: rotate(180deg);
}
</style>
