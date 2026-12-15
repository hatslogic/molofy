<template>
  <Vertical v-if="layout.orientation === 'vertical'">
    <slot />
  </Vertical>

  <Horizontal v-else-if="layout.orientation === 'horizontal'">
    <slot />
  </Horizontal>
</template>

<script setup lang="ts">
import { storeToRefs } from 'pinia'
import Horizontal from '@/theme/layouts/horizontal.vue'
import Vertical from '@/theme/layouts/vertical.vue'
import { useLayout } from '@/theme/stores/layout'

const layoutStore = useLayout()
const { layout } = storeToRefs(layoutStore)
</script>
