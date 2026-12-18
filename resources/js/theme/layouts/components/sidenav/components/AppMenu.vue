<template>
  <ul class="side-nav">
    <template v-for="item in resolvedMenuItems" :key="item.slug">
      <template v-if="!item.permission || can(item.permission)">
        <li v-if="item.isTitle" class="side-nav-title">{{ t(item.label) }}</li>
        <template v-else>
          <template v-for="(child, idx) in item.children || [item]" :key="idx">
            <MenuItemWithChildren v-if="child.children" :item="child" :open-menu-key="openMenuKey" :set-open-menu-key="setOpenMenuKey" />
            <MenuItem v-else :item="child" />
          </template>
        </template>
      </template>
    </template>
  </ul>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import { useTranslations } from '@/composables/useTranslations'
import { experiences } from '@/routes/operator'
import { menuItems } from '@/theme/layouts/menu'
import MenuItem from '@/theme/layouts/components/sidenav/components/MenuItem.vue'
import MenuItemWithChildren from '@/theme/layouts/components/sidenav/components/MenuItemWithChildren.vue'
import type { MenuItemType } from '@/theme/types'
import { scrollToElement } from '@/theme/utils/helpers'

const page = usePage()
const { t } = useTranslations()
const openMenuKey = ref<string | null>(null)

/**
 * Check whether the authenticated user has the given permission.
 */
const can = (permission: string): boolean =>
  page.props.auth.permissions.includes(permission)

/**
 * Fill the operator experiences URL when a portal scan key is present.
 */
const resolvedMenuItems = computed((): MenuItemType[] => {
  const scanKey = page.props.operator?.scan_key

  return menuItems
    .filter((item) => item.slug !== 'operator-experiences' || !!scanKey)
    .map((item) =>
      item.slug === 'operator-experiences' && scanKey
        ? { ...item, url: experiences.url(scanKey) }
        : item,
    )
})

const setOpenMenuKey = (key: string | null) => {
  openMenuKey.value = key
}

const scrollToActiveLink = () => {
  const activeItem: HTMLAnchorElement | null = document.querySelector('.side-nav-link.active')
  if (activeItem) {
    const simpleBarContent = document.querySelector('#sidenav .simplebar-content-wrapper')
    if (simpleBarContent) {
      const containerRect = simpleBarContent.getBoundingClientRect()
      const itemRect = activeItem.getBoundingClientRect()

      const offset = itemRect.top - containerRect.top - window.innerHeight * 0.4

      scrollToElement(simpleBarContent, simpleBarContent.scrollTop + offset, 500)
    }
  }
}

onMounted(() => {
  setTimeout(() => scrollToActiveLink(), 100)
})
</script>
