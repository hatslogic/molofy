<template>
  <div class="p-3 border-bottom border-dashed">
    <h5 class="mb-3 fw-bold">Color Scheme</h5>
    <BRow>
      <BCol cols="4" v-for="option in themeOptions" :key="option.value">
        <div class="form-check card-radio">
          <input class="form-check-input" type="radio" name="data-bs-theme" :id="`layout-color-${option.value}`" :value="option.value" :checked="layout.theme === option.value" @change="() => selectTheme(option.value)" />
          <label class="form-check-label p-0 w-100" :for="`layout-color-${option.value}`">
            <img :src="option.image" alt="layout-img" class="img-fluid" />
          </label>
        </div>
        <h5 class="text-center text-muted mt-2 mb-0">{{ toPascalCase(option.value) }}</h5>
      </BCol>
    </BRow>
  </div>
</template>

<script setup lang="ts">
import { storeToRefs } from 'pinia'
import type { CustomizationOptionType } from '@/theme/layouts/components/customizer/index.vue'
import { useLayout } from '@/theme/stores/layout'
import { toPascalCase } from '@/theme/utils/helpers'

import darkImg from '/images/layouts/theme-dark.png'
import lightImg from '/images/layouts/theme-light.png'
import systemImg from '/images/layouts/theme-system.png'

const themeOptions: CustomizationOptionType[] = [
  { value: 'light', image: lightImg },
  { value: 'dark', image: darkImg },
  { value: 'system', image: systemImg },
]

const layoutStore = useLayout()

const { layout } = storeToRefs(layoutStore)
const { updateLayout } = layoutStore

const selectTheme = (theme: string) => {
  updateLayout({
    theme,
    ...(theme === 'dark'
      ? { sidenavColor: 'dark', topbarColor: 'dark' }
      : {}),
  })
}
</script>
