<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useTranslations } from '@/composables/useTranslations';
import { privacy, terms } from '@/routes/legal';

const { t } = useTranslations();
</script>

<template>
    <div class="container footer-bottom">
        <p>{{ t('© 2026 MOLOFY. All rights reserved.') }}</p>
        <p class="footer-legal">
            <Link :href="terms()" class="link-btn">{{ t('Terms') }}</Link>
            <Link :href="privacy()" class="link-btn">{{
                t('Privacy Policy')
            }}</Link>
        </p>
    </div>
</template>

<style lang="scss">
@use '../../../scss/variables' as *;

.footer-bottom {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 24px;
    padding: 22px 0;
    border-top: 1px solid rgba($white, 0.1);
    font-size: $text-sm;

    p {
        margin: 0;
    }

    @media (max-width: $tablet-md) {
        flex-direction: column;
    }
    @media (max-width: $mobile-md) {
        padding: 22px 15px;
    }
}

.footer-legal {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 22px;
    align-items: center;
}

.link-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0;
    border: 0;
    background: none;
    color: rgba($white, 0.7);
    font-weight: 400;
    font-size: inherit;
    text-decoration: underline;
    text-decoration-color: transparent;
    text-underline-offset: 3px;
    transition:
        color 0.2s,
        text-decoration-color 0.2s;

    &:hover {
        color: $white;
        text-decoration-color: currentColor;
    }
}
</style>
