<script setup lang="ts">
import { useTranslations } from '@/composables/useTranslations';

const { t } = useTranslations();
</script>

<template>
    <div class="notice-bar" role="note">
        <div class="container notice-inner">
            <i class="icon-info" aria-hidden="true"></i>
            <span>{{
                t(
                    'New bookings are no longer possible. MOLOFY will cease operations on 2 September 2026.',
                )
            }}</span>
        </div>
    </div>
</template>

<style lang="scss">
@use '../../../scss/variables' as *;

.notice-bar {
    background: $navy-950;
    color: $gold-300;
    font-size: $text-sm;

    @media (max-width: $mobile-md) {
        font-size: $text-sm;
    }
}

.notice-inner {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 7px 0;
    text-align: center;

    [class^='icon-'] {
        font-size: $text-icon;
        color: $gold;

        @media (max-width: $mobile-md) {
            display: none;
        }
    }
}
</style>
