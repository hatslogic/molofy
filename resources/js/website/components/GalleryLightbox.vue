<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import type { WebsiteGalleryItem } from '@/types/website';

const props = defineProps<{
    items: WebsiteGalleryItem[];
    index: number;
}>();

const { t } = useTranslations();

const emit = defineEmits<{
    close: [];
    'update:index': [value: number];
}>();

const dialogRef = ref<HTMLElement | null>(null);
const touchStartX = ref<number | null>(null);

const current = computed(() => props.items[props.index] ?? null);
const counter = computed(() => `${props.index + 1} / ${props.items.length}`);
const canPrev = computed(() => props.items.length > 1);
const canNext = computed(() => props.items.length > 1);

function go(delta: number): void {
    if (props.items.length === 0) {
        return;
    }

    const next =
        (props.index + delta + props.items.length) % props.items.length;
    emit('update:index', next);
}

function close(): void {
    emit('close');
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        event.preventDefault();
        close();
        return;
    }

    if (event.key === 'ArrowLeft') {
        event.preventDefault();
        go(-1);
        return;
    }

    if (event.key === 'ArrowRight') {
        event.preventDefault();
        go(1);
    }
}

function onTouchStart(event: TouchEvent): void {
    touchStartX.value = event.changedTouches[0]?.clientX ?? null;
}

function onTouchEnd(event: TouchEvent): void {
    if (touchStartX.value === null) {
        return;
    }

    const endX = event.changedTouches[0]?.clientX ?? touchStartX.value;
    const delta = endX - touchStartX.value;
    touchStartX.value = null;

    if (Math.abs(delta) < 50) {
        return;
    }

    go(delta < 0 ? 1 : -1);
}

watch(
    () => props.index,
    () => {
        dialogRef.value?.focus({ preventScroll: true });
    },
);

onMounted(() => {
    document.body.style.overflow = 'hidden';
    window.addEventListener('keydown', onKeydown);
    dialogRef.value?.focus({ preventScroll: true });
});

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <div
            class="gallery-lightbox"
            role="dialog"
            aria-modal="true"
            :aria-label="t('Gallery image viewer')"
            tabindex="-1"
            ref="dialogRef"
            @click.self="close"
        >
            <button
                type="button"
                class="gallery-lightbox__close"
                :aria-label="t('Close gallery')"
                @click="close"
            >
                <i class="icon-close" aria-hidden="true"></i>
            </button>

            <button
                v-if="canPrev"
                type="button"
                class="gallery-lightbox__nav gallery-lightbox__nav--prev"
                :aria-label="t('Previous image')"
                @click="go(-1)"
            >
                <i class="icon-chevron-left" aria-hidden="true"></i>
            </button>

            <div
                class="gallery-lightbox__stage"
                @touchstart.passive="onTouchStart"
                @touchend.passive="onTouchEnd"
            >
                <Transition name="gallery-fade" mode="out-in">
                    <figure
                        v-if="current"
                        :key="current.src"
                        class="gallery-lightbox__figure"
                    >
                        <img
                            :src="current.src"
                            :alt="t(current.alt)"
                            class="gallery-lightbox__image"
                            width="1600"
                            height="1067"
                            decoding="async"
                        />
                        <figcaption class="gallery-lightbox__caption">
                            <span>{{ t(current.caption) }}</span>
                            <span class="gallery-lightbox__counter">{{
                                counter
                            }}</span>
                        </figcaption>
                    </figure>
                </Transition>
            </div>

            <button
                v-if="canNext"
                type="button"
                class="gallery-lightbox__nav gallery-lightbox__nav--next"
                :aria-label="t('Next image')"
                @click="go(1)"
            >
                <i class="icon-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </Teleport>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.gallery-lightbox {
    position: fixed;
    inset: 0;
    z-index: 1200;
    display: grid;
    place-items: center;
    padding: 72px 80px 48px;
    background: rgba($navy-950, 0.92);
    outline: none;

    @media (max-width: $tablet-md) {
        padding: 64px 16px 28px;
    }
}

.gallery-lightbox__close,
.gallery-lightbox__nav {
    position: absolute;
    display: grid;
    place-items: center;
    border: 1px solid rgba($white, 0.22);
    border-radius: 50%;
    background: rgba($white, 0.08);
    color: $white;
    transition:
        background-color 0.25s $ease,
        border-color 0.25s $ease,
        color 0.25s $ease;

    &:hover,
    &:focus-visible {
        background: $gold;
        border-color: $gold;
        color: $navy;
        outline: none;
    }
}

.gallery-lightbox__close {
    top: 20px;
    right: 20px;
    width: 46px;
    height: 46px;
    font-size: $text-icon-md;
}

.gallery-lightbox__nav {
    top: 50%;
    width: 52px;
    height: 52px;
    font-size: $text-icon-lg;
    transform: translateY(-50%);

    &--prev {
        left: 20px;
    }

    &--next {
        right: 20px;
    }

    @media (max-width: $tablet-md) {
        width: 42px;
        height: 42px;
        font-size: $text-icon-md;

        &--prev {
            left: 10px;
        }

        &--next {
            right: 10px;
        }
    }
}

.gallery-lightbox__stage {
    width: min(100%, 1120px);
    max-height: calc(100svh - 140px);
}

.gallery-lightbox__figure {
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 16px;
    align-items: center;
}

.gallery-lightbox__image {
    max-width: 100%;
    max-height: calc(100svh - 200px);
    width: auto;
    height: auto;
    object-fit: contain;
    border-radius: $radius;
    box-shadow: 0 24px 60px -24px rgba($black, 0.55);
}

.gallery-lightbox__caption {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    width: min(100%, 720px);
    color: $white;
    font-family: $font-heading;
    font-size: $text-title-sm;
    font-weight: 600;
}

.gallery-lightbox__counter {
    flex-shrink: 0;
    color: rgba($white, 0.65);
    font-family: $font-body;
    font-size: $text-sm;
    font-weight: 500;
    letter-spacing: 1px;
}

.gallery-fade-enter-active,
.gallery-fade-leave-active {
    transition:
        opacity 0.25s $ease,
        transform 0.25s $ease;
}

.gallery-fade-enter-from,
.gallery-fade-leave-to {
    opacity: 0;
    transform: translateY(8px);
}
</style>
