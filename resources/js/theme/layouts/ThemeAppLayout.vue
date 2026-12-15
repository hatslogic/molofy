<template>
    <MainLayout>
        <slot />
        <ConfirmDialog />
    </MainLayout>
</template>

<script setup lang="ts">
import ConfirmDialog from '@/theme/components/ConfirmDialog.vue';
import MainLayout from '@/theme/layouts/default.vue';
</script>