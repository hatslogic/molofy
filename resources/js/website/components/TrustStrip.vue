<script setup lang="ts">
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import {
    depositParams,
    trustItems as rawTrustItems,
} from '@/website/data/home';

const props = withDefaults(
    defineProps<{
        depositPercentage?: number;
    }>(),
    {
        depositPercentage: 10,
    },
);

const { t } = useTranslations();

const trustItems = computed(() => {
    const deposit = depositParams(props.depositPercentage);

    return rawTrustItems.map((item) => ({
        ...item,
        title: t(item.title, deposit),
        text: t(item.text, deposit),
    }));
});
</script>

<template>
    <div class="container">
        <ul class="trust-strip">
            <li v-for="item in trustItems" :key="item.title">
                <span class="trust-strip__icon">
                    <i :class="`icon icon-${item.icon}`" aria-hidden="true"></i>
                </span>
                <div>
                    <strong>{{ item.title }}</strong>
                    <span>{{ item.text }}</span>
                </div>
            </li>
        </ul>
    </div>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.trust-strip {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    margin-top: -64px;
    list-style: none;
    border: 1px solid $line;
    border-radius: 18px;
    background: $white;
    box-shadow: $shadow;

    @media (max-width: $tablet-lg) {
        grid-template-columns: repeat(2, 1fr);
    }

    @media (max-width: $tablet-md) {
        margin-top: -56px;
    }

    @media (max-width: $mobile-md) {
        grid-template-columns: 1fr;
    }

    li {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 26px 24px;

        @media (max-width: $tablet-md) {
            padding: 18px 16px;
            gap: 12px;
        }

        & + li {
            border-left: 1px solid $line;

            @media (max-width: $tablet-lg) {
                &:nth-child(3) {
                    border-left: 0;
                }

                &:nth-child(n + 3) {
                    border-top: 1px solid $line;
                }
            }

            @media (max-width: $mobile-md) {
                border-left: 0;
                border-top: 1px solid $line;
            }
        }
    }
}

.trust-strip__icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: $cream-100;
    color: $gold-600;
    font-size: $text-icon-md;

    @media (max-width: $tablet-md) {
        width: 40px;
        height: 40px;
        font-size: $text-icon;
    }
}

.trust-strip strong {
    display: block;
    font-size: $text-md;
    font-weight: 600;
    line-height: 1.3;
    color: $ink;
}

.trust-strip span {
    font-size: $text-sm;
    font-weight: 400;
    color: $muted;
    .icon {
        font-size: $text-icon-lg;
        color: $gold-600;
    }
}
</style>
