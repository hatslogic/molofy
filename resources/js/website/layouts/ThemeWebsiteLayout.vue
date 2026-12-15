<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted } from 'vue';
import WebsiteFooter from '@/website/layouts/components/footer/index.vue';
import WebsiteHeader from '@/website/layouts/components/header/index.vue';
import { scrollToHash } from '@/website/utils/scrollToHash';

onMounted(() => {
    scrollToHash();
});

const removeSuccessListener = router.on('success', () => {
    scrollToHash();
});

onBeforeUnmount(() => {
    removeSuccessListener();
});
</script>

<template>
    <div class="site-shell">
        <WebsiteHeader />

        <main class="page-main">
            <slot />
        </main>

        <WebsiteFooter />
    </div>
</template>
