<template>

  <Head :title="title" />
  <div class="page-title-head d-flex align-items-center" :class="{ 'py-2': subtitle }">
    <div class="flex-grow-1">
      <h4 class="fs-sm page-main-title fw-bold m-0">{{ title }}</h4>
      <p v-if="subtitle" class="text-muted fs-xs mb-0 mt-1">{{ subtitle }}</p>
    </div>

    <div class="text-end">
      <ol class="breadcrumb m-0 py-0">
        <li class="breadcrumb-item d-flex align-items-center">
          <Link href="/">{{ META_DATA.name }}</Link>
        </li>
        <li v-if="parent" class="breadcrumb-item d-flex align-items-center">
          <Link :href="parentUrl ?? '#'">{{ parent }}</Link>
        </li>
        <li class="breadcrumb-item active">{{ title }}</li>
      </ol>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { Link } from '@inertiajs/vue3'

import { META_DATA } from '@/theme/config/constants'

type PropsType = {
  title: string
  /** Short description shown under the title. */
  subtitle?: string
  subtitleUrl?: string
  /** Parent page label shown in the breadcrumb trail. */
  parent?: string
  parentUrl?: string
}

defineProps<PropsType>()
</script>
