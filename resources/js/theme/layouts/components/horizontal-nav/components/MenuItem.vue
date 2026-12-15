<template>
  <Link v-if="menuLevel > 1" :to="item.url ?? ''" :class="`${linkClass} ${item.isDisabled ? 'disabled' : ''}`">
    <span v-if="item.icon && menuLevel < 2" class="menu-icon"><Icon :icon="item.icon" class="fs-xl" /></span>
    <span class="menu-text">{{ t(item.label) }}</span>
    <span v-if="item.badge" class="badge" :class="item.badge.className">{{ item.badge.text }}</span>
  </Link>

  <li v-else :class="`${wrapperClass} ${isActive ? 'active' : ''}`">
    <Link :href="item.url ?? ''" :class="`${linkClass} ${item.isDisabled ? 'disabled' : ''}`">
      <span v-if="item.icon" class="menu-icon"><Icon :icon="item.icon" class="fs-xl" /></span>
      <span class="menu-text">{{ t(item.label) }}</span>
      <span v-if="item.badge" :class="item.badge.className" class="badge">{{ item.badge.text }}</span>
    </Link>
  </li>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useTranslations } from '@/composables/useTranslations'
import Icon from '@/theme/components/wrappers/Icon.vue'
import type { MenuItemType } from '@/theme/types'

type PropsType = {
  item: MenuItemType
  linkClass?: string
  wrapperClass?: string
  level?: number
}

const props = defineProps<PropsType>()

const { t } = useTranslations()
const menuLevel = props.level ?? 1

const route = usePage()
const pathname = computed(() => route.url)

const isActive = props.item.url && pathname.value.endsWith(props.item.url)
</script>
