<template>
  <div id="language-selector-rounded" class="topbar-item">
    <BDropdown placement="bottom-end" :variant="null" no-caret toggle-class="topbar-link fw-bold" offset="5">
      <template #button-content>
        <img :src="currentFlag" :alt="currentName" class="rounded-circle me-2" height="18" />
        <span id="selected-language-code">{{ locale.toUpperCase() }}</span>
      </template>

      <BDropdownItem
        v-for="item in locales"
        :key="item.code"
        :active="locale === item.code"
        @click="selectLanguage(item.code, item.dir)"
      >
        <img :src="flagForLocale(item.code)" :alt="item.name" class="me-1 rounded-circle" height="18" />
        <span class="align-middle">{{ item.name }}</span>
      </BDropdownItem>
    </BDropdown>
  </div>
</template>

<script setup lang="ts">
import { BDropdown, BDropdownItem } from 'bootstrap-vue-next'
import { computed } from 'vue'
import { useTranslations } from '@/composables/useTranslations'
import { useLayout } from '@/theme/stores/layout'
import type { LocaleDirection } from '@/types'

import FlagDe from '/images/flags/de.svg'
import FlagIt from '/images/flags/it.svg'
import FlagUs from '/images/flags/us.svg'

const flagMap: Record<string, string> = {
  de: FlagDe,
  en: FlagUs,
  it: FlagIt,
}

const { locale, locales, setLocale } = useTranslations()
const { updateLayout } = useLayout()

const flagForLocale = (code: string): string => flagMap[code] ?? FlagUs

const currentFlag = computed(() => flagForLocale(locale.value))

const currentName = computed(
  () => locales.value.find((item) => item.code === locale.value)?.name ?? locale.value.toUpperCase(),
)

const selectLanguage = (code: string, dir: LocaleDirection) => {
  updateLayout({ dir })
  setLocale(code)
}
</script>
