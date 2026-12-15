<template>
  <div class="sidenav-menu">
    <Link href="/" class="logo">
      <span class="logo logo-light">
        <span class="logo-lg"><img src="/images/logo.png" alt="Molofy" width="160" height="40" decoding="async" /></span>
        <span class="logo-sm"><img src="/images/logo-sm.png" alt="Molofy" width="60" height="60" decoding="async" /></span>
      </span>

      <span class="logo logo-dark">
        <span class="logo-lg"><img src="/images/logo-black.png" alt="Molofy" width="160" height="40" decoding="async" /></span>
        <span class="logo-sm"><img src="/images/logo-sm.png" alt="Molofy" width="60" height="60" decoding="async" /></span>
      </span>
    </Link>

    <OnHoverToggle />

    <OffcanvasToggle />

    <simplebar id="sidenav" class="scrollbar">
      <UserProfileCondensed />

      <AppMenu />
    </simplebar>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import simplebar from 'simplebar-vue'
import AppMenu from './components/AppMenu.vue'

import OffcanvasToggle from './components/OffcanvasToggle.vue'
import OnHoverToggle from './components/OnHoverToggle.vue'
import UserProfileCondensed from './components/UserProfileCondensed.vue'
</script>
