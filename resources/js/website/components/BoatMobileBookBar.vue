<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import BookingController from '@/actions/App/Modules/Website/Http/Controllers/BookingController';

const { t } = useTranslations();

const props = defineProps<{
    price: string;
    boatSlug: string;
    date?: string | null;
    target: HTMLElement | null;
}>();

const startData = computed(() => ({
    boat: props.boatSlug,
    date: props.date ?? '',
    adults: 1,
    children: 0,
}));

const isVisible = ref(false);
let observer: IntersectionObserver | null = null;

function disconnect(): void {
    observer?.disconnect();
    observer = null;
}

watch(
    () => props.target,
    (el) => {
        disconnect();
        isVisible.value = false;

        if (!el || !('IntersectionObserver' in window)) {
            return;
        }

        observer = new IntersectionObserver(([entry]) => {
            isVisible.value = !entry?.isIntersecting;
        });
        observer.observe(el);
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    disconnect();
});
</script>

<template>
    <div class="mobile-book-bar" :class="{ 'is-visible': isVisible }">
        <p>
            <strong>{{ price }}</strong>
            <span>{{ t('/ Person') }}</span>
        </p>
        <Link
            :href="BookingController.start.url()"
            method="post"
            :data="startData"
            class="btn-gold"
        >
            {{ t('Book This Boat') }}
        </Link>
    </div>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.mobile-book-bar {
    display: none;

    @media (max-width: $tablet-lg) {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 90;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 12px 24px;
        padding-bottom: max(12px, env(safe-area-inset-bottom));
        border-top: 1px solid $line;
        background: rgba($white, 0.97);
        box-shadow: 0 -10px 30px -14px rgba($navy, 0.3);
        transform: translateY(110%);
        transition: transform 0.35s $ease;

        &.is-visible {
            transform: none;
        }

        p {
            margin: 0;
            color: $muted;
            font-size: 13px;
        }

        strong {
            font-family: $font-heading;
            font-size: 1.5rem;
            color: $ink;
        }
    }
}
</style>
