<script setup lang="ts">
withDefaults(
    defineProps<{
        eyebrow: string;
        titleHtml: string;
        text?: string;
        titleId: string;
        center?: boolean;
        light?: boolean;
    }>(),
    {
        text: undefined,
        center: false,
        light: false,
    },
);
</script>

<template>
    <div class="section-head" :class="{ 'section-head--center': center }">
        <span class="eyebrow" :class="{ 'eyebrow--light': light }">{{
            eyebrow
        }}</span>
        <h2 class="section-title" :id="titleId" v-html="titleHtml"></h2>
        <p v-if="text" class="section-text">{{ text }}</p>
    </div>
</template>
