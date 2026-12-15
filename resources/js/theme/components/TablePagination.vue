<template>
  <div v-if="totalItems > 0" class="d-flex justify-content-between align-items-center">
    <span class="text-muted">
      {{ t('Showing') }}
      <span class="fw-semibold">{{ start }}</span>
      {{ t('to') }}
      <span class="fw-semibold">{{ end }}</span>
      {{ t('of') }}
      <span class="fw-semibold">{{ totalItems }}</span>
      {{ label }}
    </span>

    <BPagination v-model="pageProxy" :total-rows="totalItems" :per-page="perPage" align="end" first-number last-number class="mb-0 pagination-boxed pagination-sm">
      <template #prev-text>
        <Icon icon="arrow-left-s-line" />
      </template>
      <template #next-text>
        <Icon icon="arrow-right-s-line" />
      </template>
    </BPagination>
  </div>
</template>

<script setup lang="ts">
import { BPagination } from 'bootstrap-vue-next'
import { computed } from 'vue'
import { useTranslations } from '@/composables/useTranslations'
import Icon from '@/theme/components/wrappers/Icon.vue'

type Props = {
  currentPage: number
  perPage: number
  totalItems: number
  label?: string
}

const props = withDefaults(defineProps<Props>(), {
  label: 'items',
})

const { t } = useTranslations()

const emit = defineEmits<{
  (e: 'update:currentPage', page: number): void
}>()

// Proxy computed for v-model
const pageProxy = computed({
  get: () => props.currentPage,
  set: (val) => emit('update:currentPage', val),
})
const start = computed(() => (props.totalItems === 0 ? 0 : (props.currentPage - 1) * props.perPage + 1))
const end = computed(() => Math.min(props.currentPage * props.perPage, props.totalItems))
</script>
