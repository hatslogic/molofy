
<script setup lang="ts">
import { useId } from 'vue'

defineProps<{
    title: string
    subtitle?: string
}>()

const titleId = `booking-card-${useId()}`
</script>

<template>
    <section
        class="card border h-100"
        :aria-labelledby="titleId"
    >
        <div class="card-header bg-transparent d-block">
            <h3
                :id="titleId"
                class="card-title mb-1"
            >
                {{ title }}
            </h3>

            <p
                v-if="subtitle"
                class="card-subtitle text-body-secondary mb-0"
            >
                {{ subtitle }}
            </p>
        </div>

        <div class="card-body">
            <slot />
        </div>
    </section>
</template>
