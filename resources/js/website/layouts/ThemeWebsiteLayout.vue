<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, onMounted } from 'vue';
import WebsiteFooter from '@/website/layouts/components/footer/index.vue';
import WebsiteHeader from '@/website/layouts/components/header/index.vue';
import {
    clearHistoryRestore,
    markHistoryRestore,
} from '@/website/stores/bookingDraft';
import { syncDatePickers } from '@/website/utils/initDatePickers';
import { scrollToHash } from '@/website/utils/scrollToHash';

const onPopState = (): void => {
    markHistoryRestore();
};

onMounted(() => {
    window.addEventListener('popstate', onPopState);
    scrollToHash();
    syncDatePickers();
});

const removeSuccessListener = router.on('success', () => {
    clearHistoryRestore();
    scrollToHash();
    void nextTick(() => {
        syncDatePickers();
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('popstate', onPopState);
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
