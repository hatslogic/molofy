<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useTranslations } from '@/composables/useTranslations';

const { t } = useTranslations();

export type BreadcrumbItem = {
    label: string;
    href?: string;
};

defineProps<{
    items: BreadcrumbItem[];
}>();
</script>

<template>
    <nav class="breadcrumbs" :aria-label="t('Breadcrumb')">
        <ol>
            <li v-for="(item, index) in items" :key="`${item.label}-${index}`">
                <Link v-if="item.href" :href="item.href">{{
                    t(item.label)
                }}</Link>
                <span v-else aria-current="page">{{ item.label }}</span>
            </li>
        </ol>
    </nav>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.breadcrumbs ol {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    padding: 22px 0 18px;
    list-style: none;
    margin: 0;
    font-size: 13px;
    color: $muted;
}

.breadcrumbs li + li::before {
    content: '/';
    margin-right: 6px;
    color: $line-strong;
}

.breadcrumbs a:hover {
    color: $gold-600;
}

.breadcrumbs [aria-current] {
    color: $ink;
    font-weight: 500;
}
</style>
