<script setup lang="ts">
import WebsiteFooter from '@/website/layouts/components/footer/index.vue';
import WebsiteHeader from '@/website/layouts/components/header/index.vue';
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
