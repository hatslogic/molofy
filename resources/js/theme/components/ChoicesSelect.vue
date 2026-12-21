<template>
  <label v-if="label" :for="id" class="form-label text-muted">
    {{ label }}
  </label>

  <select
    ref="selectRef"
    :id="id"
    data-choices
    :multiple="multiple"
    @change="updateValue"
    v-bind="$attrs"
  >
    <slot />
    <template v-if="options">
      <option v-for="(option, idx) in options" :key="idx" :value="option.value">
        {{ option.text }}
      </option>
    </template>
  </select>
</template>

<script setup lang="ts">
import type Choices from 'choices.js'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'

defineOptions({ inheritAttrs: false })

type ChoicesValue = string | number | Array<string | number>

type ChoicesSelectPropsType = {
  id: string
  label?: string
  modelValue?: ChoicesValue
  options?: { value: string | number; text: string }[]
  choiceOptions?: object
  multiple?: boolean
}

const props = withDefaults(defineProps<ChoicesSelectPropsType>(), {
  multiple: false,
})

const emit = defineEmits<{
  (e: 'update:modelValue', value: ChoicesValue): void
}>()

type ChoicesWithInput = Choices & {
  input?: {
    placeholder: string
    setWidth: () => void
  }
}

const selectRef = ref<HTMLSelectElement | null>(null)
let choicesInstance: ChoicesWithInput | null = null

/**
 * Clear the multi-select search input placeholder once options are selected.
 */
const syncPlaceholderVisibility = (hasSelection: boolean): void => {
  if (!choicesInstance?.input) {
    return
  }

  const placeholderValue =
    (props.choiceOptions as { placeholderValue?: string } | undefined)
      ?.placeholderValue ?? ''

  choicesInstance.input.placeholder = hasSelection ? '' : placeholderValue
  choicesInstance.input.setWidth()
}

const updateValue = (e: Event) => {
  const select = e.target as HTMLSelectElement

  if (props.multiple) {
    const values = Array.from(select.selectedOptions).map(
      (option) => option.value,
    )

    syncPlaceholderVisibility(values.length > 0)
    emit('update:modelValue', values)
    return
  }

  emit('update:modelValue', select.value)
}

const syncValue = () => {
  if (!choicesInstance || props.modelValue === undefined) {
    return
  }

  if (props.multiple) {
    const values = (
      Array.isArray(props.modelValue)
        ? props.modelValue
        : String(props.modelValue).split(',')
    )
      .map(String)
      .filter(Boolean)

    const current = Array.from(selectRef.value?.selectedOptions ?? []).map(
      (option) => option.value,
    )

    if (
      values.length === current.length &&
      values.every((value) => current.includes(value))
    ) {
      syncPlaceholderVisibility(values.length > 0)
      return
    }

    choicesInstance.removeActiveItems()

    if (values.length > 0) {
      choicesInstance.setChoiceByValue(values)
    }

    syncPlaceholderVisibility(values.length > 0)

    return
  }

  if (props.modelValue !== '') {
    choicesInstance.setChoiceByValue(String(props.modelValue))
  }
}

onMounted(async () => {
  const ChoicesLib = (await import('choices.js')).default

  if (selectRef.value) {
    choicesInstance = new ChoicesLib(selectRef.value, {
      searchEnabled: true,
      itemSelectText: '',
      shouldSort: false,
      ...props.choiceOptions,
    })

    syncValue()
  }
})

watch(() => props.modelValue, syncValue)

onBeforeUnmount(() => {
  choicesInstance?.destroy()
  choicesInstance = null
})
</script>
