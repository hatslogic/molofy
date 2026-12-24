<script setup lang="ts">
import { computed, ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import GalleryLightbox from './GalleryLightbox.vue';
import type { WebsiteGalleryItem } from '@/types/website';

const props = defineProps<{
    images: string[];
    name: string;
}>();

const { t } = useTranslations();

const activeIndex = ref<number | null>(null);

const mosaicImages = computed(() => props.images.slice(0, 5));

const lightboxItems = computed<WebsiteGalleryItem[]>(() =>
    props.images.map((src, index) => ({
        src,
        caption: props.name,
        alt: t('{name} – photo {number}', {
            name: props.name,
            number: index + 1,
        }),
    })),
);

function openAt(index: number): void {
    activeIndex.value = index;
}

function closeLightbox(): void {
    activeIndex.value = null;
}
</script>

<template>
    <section class="container detail-gallery" :aria-label="t('Photo Gallery')">
        <div class="dg-grid">
            <button
                v-for="(src, index) in mosaicImages"
                :key="src"
                type="button"
                class="dg-item"
                :class="{ 'dg-main': index === 0 }"
                :aria-label="t('Expand Photo {number}', { number: index + 1 })"
                @click="openAt(index)"
            >
                <img
                    :src="src"
                    :alt="
                        t('{name} – photo {number}', {
                            name,
                            number: index + 1,
                        })
                    "
                    width="1200"
                    height="800"
                    decoding="async"
                    :fetchpriority="index === 0 ? 'high' : undefined"
                    :loading="index === 0 ? undefined : 'lazy'"
                />
            </button>
        </div>

        <button
            type="button"
            class="btn-light btn-sm dg-all"
            @click="openAt(0)"
        >
            <i class="icon-grid" aria-hidden="true"></i>
            {{ t('View All {count} Photos', { count: images.length }) }}
        </button>

        <GalleryLightbox
            v-if="activeIndex !== null"
            :items="lightboxItems"
            :index="activeIndex"
            @update:index="activeIndex = $event"
            @close="closeLightbox"
        />
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.detail-gallery {
    position: relative;
}

.dg-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    grid-template-rows: 230px 230px;
    gap: 8px;
    overflow: hidden;
    border-radius: 18px;

    @media (max-width: $tablet-lg) {
        grid-template-rows: 180px 180px;
    }

    @media (max-width: $tablet-md) {
        grid-template-columns: 1fr 1fr;
        grid-template-rows: 230px 120px;
    }
}

.dg-item {
    position: relative;
    display: block;
    overflow: hidden;
    padding: 0;
    border: 0;
    background: $cream-200;
    cursor: pointer;

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition:
            transform 0.9s $ease,
            filter 0.4s;
    }

    &::after {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba($navy-950, 0.18);
        opacity: 0;
        transition: opacity 0.3s;
    }

    &:hover img {
        transform: scale(1.05);
    }

    &:hover::after {
        opacity: 1;
    }
}

.dg-main {
    grid-row: span 2;

    @media (max-width: $tablet-md) {
        grid-column: 1 / -1;
        grid-row: auto;
    }
}

.dg-item:nth-child(n + 6) {
    display: none;
}

@media (max-width: $tablet-md) {
    .dg-item:nth-child(n + 4) {
        display: none;
    }
}

.dg-all {
    position: absolute;
    right: 20px;
    bottom: 20px;
    box-shadow: $shadow;

    @media (max-width: $tablet-md) {
        right: 12px;
        bottom: 12px;
    }
}

.detail-gallery .btn-light {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 14px;
    border: 1.5px solid rgba($white, 0.6);
    border-radius: 8px;
    background: rgba($white, 0.92);
    color: $navy;
    font-size: $text-sm;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    backdrop-filter: blur(6px);
    transition:
        background-color 0.25s $ease,
        color 0.25s $ease;

    &:hover {
        background: $white;
        color: $navy;
    }
}
</style>
