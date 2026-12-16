
<script setup lang="ts">
defineProps<{
    label: string
    value: string | number | null
}>()
</script>

<template>
    <div class="d-flex justify-content-between align-items-start gap-3 py-2">
        <dt class="text-muted fw-normal mb-0">
            {{ label }}
        </dt>

        <dd class="text-end fw-medium mb-0">
            {{ value ?? '—' }}
        </dd>
    </div>
</template>
