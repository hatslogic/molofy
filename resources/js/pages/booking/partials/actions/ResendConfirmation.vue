<script setup lang="ts">
const emit = defineEmits<{
    resend: [];
}>();
</script>

<template>
    <button type="button" class="btn btn-primary" @click="emit('resend')">
        Resend confirmation
    </button>
</template>
