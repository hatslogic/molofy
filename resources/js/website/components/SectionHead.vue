<script setup lang="ts">
withDefaults(
    defineProps<{
        eyebrow: string;
        titleHtml: string;
        text?: string;
        titleId: string;
        headingTag?: 'h1' | 'h2';
        center?: boolean;
        light?: boolean;
    }>(),
    {
        text: undefined,
        headingTag: 'h2',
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
        <component
            :is="headingTag"
            class="section-title"
            :id="titleId"
            v-html="titleHtml"
        />
        <p v-if="text" class="section-text">{{ text }}</p>
    </div>
</template>
