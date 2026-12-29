<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ text: string }>();

// Odd parts are the ones wrapped in <em> tags.
const parts = computed(() => props.text.split(/<\/?em>/));
</script>

<template>
    <span>
        <template v-for="(part, index) in parts" :key="index">
            <em v-if="index % 2">{{ part }}</em>
            <template v-else>{{ part }}</template>
        </template>
    </span>
</template>
