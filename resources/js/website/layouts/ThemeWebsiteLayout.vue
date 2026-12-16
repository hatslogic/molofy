<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, onMounted } from 'vue';
import WebsiteFooter from '@/website/layouts/components/footer/index.vue';
import WebsiteHeader from '@/website/layouts/components/header/index.vue';
import { syncDatePickers } from '@/website/utils/initDatePickers';
import { scrollToHash } from '@/website/utils/scrollToHash';

onMounted(() => {
    scrollToHash();
    syncDatePickers();
});

const removeSuccessListener = router.on('success', () => {
    scrollToHash();
    void nextTick(() => {
        syncDatePickers();
    });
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
