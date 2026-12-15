<template>
  <div id="search-box-adornment" class="app-search-pill input-group d-none d-xl-flex">
    <BFormInput type="search" class="topbar-search" name="search" :placeholder="t('Quick Search...')" />
    <BButton variant="secondary" class="btn-icon" type="button">
      <Icon icon="search-line" />
    </BButton>
  </div>
</template>

<script lang="ts" setup>
import { useTranslations } from '@/composables/useTranslations'
import Icon from '@/theme/components/wrappers/Icon.vue'

const { t } = useTranslations()
</script>
