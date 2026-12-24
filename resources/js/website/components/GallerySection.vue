<script setup lang="ts">
import { computed, ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import type { WebsiteGalleryItem } from '@/types/website';
import GalleryLightbox from './GalleryLightbox.vue';
import SectionHead from './SectionHead.vue';

const props = withDefaults(
    defineProps<{
        items?: WebsiteGalleryItem[];
    }>(),
    {
        items: () => [],
    },
);

const { t } = useTranslations();
const activeIndex = ref<number | null>(null);

const galleryItems = computed(() => props.items);

/**
 * Open the lightbox at the given gallery index.
 */
function openAt(index: number): void {
    activeIndex.value = index;
}

/**
 * Close the gallery lightbox.
 */
function closeLightbox(): void {
    activeIndex.value = null;
}
</script>

<template>
    <section
        class="section gallery"
        id="gallery"
        aria-labelledby="galleryTitle"
    >
        <div class="container">
            <SectionHead
                center
                :eyebrow="t('Gallery')"
                title-id="galleryTitle"
                :title-html="t('Moments from <em>the archipelago</em>')"
                :text="
                    t(
                        'Granite coves, turquoise shallows and long golden evenings – a taste of what awaits on board.',
                    )
                "
            />

            <div class="gallery-grid">
                <button
                    v-for="(item, index) in galleryItems"
                    :key="item.src"
                    type="button"
                    class="gallery-item"
                    :class="{
                        'g-wide': item.wide,
                        'g-tall': item.tall,
                    }"
                    :aria-label="
                        t('Expand {caption}', { caption: t(item.caption) })
                    "
                    @click="openAt(index)"
                >
                    <img
                        :src="item.src"
                        :alt="t(item.alt)"
                        width="800"
                        height="600"
                        loading="lazy"
                        decoding="async"
                    />
                    <span class="gallery-caption">{{ t(item.caption) }}</span>
                </button>
            </div>
        </div>

        <GalleryLightbox
            v-if="activeIndex !== null"
            :items="galleryItems"
            :index="activeIndex"
            @update:index="activeIndex = $event"
            @close="closeLightbox"
        />
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    grid-auto-rows: 230px;
    grid-auto-flow: dense;
    gap: 16px;

    @media (max-width: $tablet-lg) {
        grid-template-columns: repeat(3, 1fr);
        grid-auto-rows: 200px;
    }

    @media (max-width: $tablet-md) {
        grid-template-columns: repeat(2, 1fr);
        grid-auto-rows: 170px;
        gap: 10px;
    }
}

.gallery-item {
    position: relative;
    display: block;
    width: 100%;
    height: 100%;
    padding: 0;
    border: 0;
    overflow: hidden;
    border-radius: $radius;
    background: $cream-300;
    cursor: zoom-in;
    text-align: left;
    color: inherit;

    &.g-wide {
        grid-column: span 2;
    }

    &.g-tall {
        grid-row: span 2;
    }

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition:
            transform 1s $ease,
            filter 0.5s;
    }

    &::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(
            180deg,
            transparent 45%,
            rgba($navy-950, 0.7)
        );
        opacity: 0;
        transition: opacity 0.4s $ease;
    }

    &:hover,
    &:focus-visible {
        img {
            transform: scale(1.07);
        }

        &::after,
        .gallery-caption {
            opacity: 1;
            transform: none;
        }
    }

    @media (max-width: $tablet-md) {
        &::after,
        .gallery-caption {
            opacity: 1;
            transform: none;
        }
    }
}

.gallery-caption {
    position: absolute;
    left: 20px;
    right: 20px;
    bottom: 18px;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: $white;
    font-family: $font-heading;
    font-size: $text-title-xs;
    font-weight: 600;
    line-height: 1.18;
    opacity: 0;
    transform: translateY(10px);
    transition:
        opacity 0.4s $ease,
        transform 0.4s $ease;

    @media (max-width: $tablet-md) {
        left: 14px;
        right: 14px;
        bottom: 12px;
        font-size: $text-lead;

        &::after {
            display: none;
        }
    }

    &::after {
        content: '\e914';
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: $gold;
        color: $navy;
        font-family: molofy-icons;
        font-size: $text-icon;
        line-height: 1;
        speak: never;
    }
}
</style>
