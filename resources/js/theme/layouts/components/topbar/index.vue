<template>
  <header ref="topbar" class="app-topbar" :class="{ 'topbar-active': isActive }">
    <BContainer fluid class="topbar-menu">
      <div class="d-flex align-items-center gap-2">
        <!-- Topbar Brand Logo -->
        <div class="logo-topbar">
          <Link href="/" class="logo-light">
            <span class="logo-lg">
              <img src="/images/logo.png" alt="Molofy" width="160" height="40" decoding="async" />
            </span>
            <span class="logo-sm">
              <img src="/images/logo-sm.png" alt="Molofy" width="60" height="60" decoding="async" />
            </span>
          </Link>

          <Link href="/" class="logo-dark">
            <span class="logo-lg">
              <img src="/images/logo-black.png" alt="Molofy" width="160" height="40" decoding="async" />
            </span>
            <span class="logo-sm">
              <img src="/images/logo-sm.png" alt="Molofy" width="60" height="60" decoding="async" />
            </span>
          </Link>
        </div>

        <!-- Sidebar Menu Toggle Button -->
        <MenuToggler />

        <!-- Horizontal Menu Toggle Button -->
        <button class="topnav-toggle-button px-2" data-bs-toggle="collapse" data-bs-target="#topnav-menu">
          <Icon icon="menu-line" />
        </button>

      </div>

      <div class="d-flex align-items-center gap-2">
        <ThemeToggler />

        <NotificationDropdownPeople />

        <FullscreenToggler />

        <CustomizerToggler />

        <LanguageSelectorRounded />

        <MolofyUserDropdown />
      </div>
    </BContainer>
  </header>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import Icon from '@/theme/components/wrappers/Icon.vue'
import MenuToggler from './components/MenuToggler.vue'

import ThemeToggler from './components/ThemeToggler.vue'

import LanguageSelectorRounded from './components/LanguageSelectorRounded.vue'

import NotificationDropdownPeople from './components/NotificationDropdownPeople.vue'

import FullscreenToggler from './components/FullscreenToggler.vue'

import CustomizerToggler from './components/CustomizerToggler.vue'

import MolofyUserDropdown from './components/MolofyUserDropdown.vue'

import { onMounted, onUnmounted, ref } from 'vue'

const isActive = ref(false)
const topbar = ref<HTMLElement | null>(null)

const onScroll = () => {
  isActive.value = window.scrollY > 50
}

onMounted(() => {
  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()
})

onUnmounted(() => {
  window.removeEventListener('scroll', onScroll)
})
</script>
