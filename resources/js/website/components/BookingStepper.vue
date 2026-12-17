<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import { index as boatsIndex, show as boatShow } from '@/routes/boats';
import {
    create as bookingCreate,
    summary as bookingSummary,
    visitorInformation,
} from '@/routes/booking';
import { bookingSteps } from '@/website/data/booking';

const props = defineProps<{
    current: number;
    boatSlug?: string | null;
}>();

const { t } = useTranslations();

const gaps = bookingSteps.length - 1;

const progress = computed(() => Math.min(props.current / gaps, 1));

const items = computed(() => {
    const boatQuery = props.boatSlug
        ? { query: { boat: props.boatSlug } }
        : undefined;

    return bookingSteps.map((step, index) => {
        let href: string | null = null;

        if (index < props.current) {
            if (index === 0) {
                href = props.boatSlug
                    ? boatShow.url(props.boatSlug)
                    : boatsIndex.url();
            } else if (index === 1) {
                href = bookingCreate.url(boatQuery);
            } else if (index === 2) {
                href = visitorInformation.url(boatQuery);
            } else {
                href = bookingSummary.url(boatQuery);
            }
        }

        return {
            ...step,
            label: t(step.label),
            index,
            href,
            isDone: index < props.current,
            isCurrent: index === props.current,
            position: index / gaps,
        };
    });
});
</script>

<template>
    <ol
        class="stepper"
        :aria-label="t('Booking Progress')"
        :style="{ '--progress': progress }"
    >
        <li
            v-for="item in items"
            :key="item.key"
            class="stepper__item"
            :class="{
                'is-done': item.isDone,
                'is-current': item.isCurrent,
            }"
            :style="{ '--p': item.position }"
        >
            <Link v-if="item.href" :href="item.href">
                <span class="stepper__num">
                    <i
                        v-if="item.isDone"
                        class="icon-check"
                        aria-hidden="true"
                    ></i>
                    <template v-else>{{ item.index + 1 }}</template>
                </span>
                <span class="stepper__label">{{ item.label }}</span>
            </Link>
            <span v-else :aria-current="item.isCurrent ? 'step' : undefined">
                <span class="stepper__num">{{ item.index + 1 }}</span>
                <span class="stepper__label">{{ item.label }}</span>
            </span>
        </li>
    </ol>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.stepper {
    position: relative;
    min-height: 68px;
    margin: 0;
    padding: 0;
    list-style: none;

    &::before,
    &::after {
        content: '';
        position: absolute;
        top: 13.5px;
        left: 15px;
        height: 3px;
        border-radius: 2px;
    }

    &::before {
        right: 15px;
        background: $line-strong;
    }

    &::after {
        width: calc((100% - 30px) * var(--progress, 0));
        background: $gold;
        transition: width 0.4s $ease;
    }
}

.stepper__item {
    position: absolute;
    top: 0;
    left: calc((100% - 30px) * var(--p, 0));
    width: 30px;
    z-index: 2;

    > a,
    > span {
        display: block;
        color: inherit;
        text-decoration: none;
    }
}

.stepper__num {
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    border: 1.5px solid $line-strong;
    border-radius: 50%;
    background: $white;
    font-size: 13px;
    font-weight: 600;
}

.stepper__label {
    position: absolute;
    top: 42px;
    left: 15px;
    transform: translateX(-50%);
    white-space: nowrap;
    font-size: $text-sm;
    font-weight: 500;
    color: $muted;
    transition: color 0.2s;

    @media (max-width: $tablet-md) {
        display: none;
    }
}

.stepper__item:first-child .stepper__label {
    left: 0;
    transform: none;
}

.stepper__item:last-child .stepper__label {
    left: auto;
    right: 0;
    transform: none;
}

.stepper__item.is-done {
    .stepper__num {
        background: $gold;
        border-color: $gold;
        color: $navy;
    }

    .stepper__label {
        color: $ink;
    }
}

.stepper__item.is-current {
    .stepper__num {
        background: $navy;
        border-color: $navy;
        color: $white;
    }

    .stepper__label {
        display: inline;
        color: $ink;
        font-weight: 600;
    }
}
</style>
