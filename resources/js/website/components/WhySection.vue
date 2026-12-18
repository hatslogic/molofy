<script setup lang="ts">
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import SectionHead from './SectionHead.vue';
import {
    depositParams,
    howSteps as rawHowSteps,
    whyCards as rawWhyCards,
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

const deposit = computed(() => depositParams(props.depositPercentage));

const whyCards = computed(() =>
    rawWhyCards.map((card) => ({
        ...card,
        title: t(card.title),
        text: t(card.text, deposit.value),
    })),
);

const howSteps = computed(() =>
    rawHowSteps.map((step) => ({
        ...step,
        title: t(step.title),
        text: t(step.text, deposit.value),
    })),
);
</script>

<template>
    <section class="section why" id="why" aria-labelledby="whyTitle">
        <div class="container">
            <SectionHead
                center
                light
                :eyebrow="t('Why MOLOFY')"
                title-id="whyTitle"
                :title-html="t('Why book your boat day <em>with us?</em>')"
                :text="
                    t(
                        'We take care of the details so you can simply enjoy the sea.',
                    )
                "
            />

            <div class="why-grid">
                <article
                    v-for="card in whyCards"
                    :key="card.title"
                    class="why-card"
                >
                    <span class="why-card__icon">
                        <i
                            :class="`icon icon-${card.icon}`"
                            aria-hidden="true"
                        ></i>
                    </span>
                    <h3>{{ card.title }}</h3>
                    <p>{{ card.text }}</p>
                </article>
            </div>

            <ol class="how-steps" :aria-label="t('How booking works')">
                <li v-for="step in howSteps" :key="step.step">
                    <span>{{ step.step }}</span>
                    <div>
                        <strong>{{ step.title }}</strong>
                        <p>{{ step.text }}</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.why {
    position: relative;
    overflow: hidden;
    background: $navy;
    color: rgba($white, 0.72);
    isolation: isolate;

    &::before {
        content: '';
        position: absolute;
        inset: 0;
        z-index: -1;
        background:
            radial-gradient(
                900px 400px at 85% 0%,
                rgba($gold, 0.14),
                transparent 60%
            ),
            radial-gradient(
                700px 400px at 0% 100%,
                rgba($ocean, 0.25),
                transparent 60%
            );
    }

    &::after {
        content: '';
        position: absolute;
        right: -120px;
        bottom: -120px;
        z-index: -1;
        width: 420px;
        height: 420px;
        background: url('/images/logo/molofy-mark.svg') center / contain
            no-repeat;
        opacity: 0.05;
        transform: rotate(-14deg);
    }

    .section-title {
        color: $white;

        em {
            color: $gold;
        }
    }

    .section-text {
        color: rgba($white, 0.65);
    }
}

.why-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;

    @media (max-width: $tablet-lg) {
        grid-template-columns: repeat(2, 1fr);
    }

    @media (max-width: $tablet-md) {
        grid-template-columns: 1fr;
    }
}

.why-card {
    padding: 34px 30px;
    border: 1px solid rgba($white, 0.1);
    border-radius: 18px;
    background: rgba($white, 0.035);
    transition:
        background-color 0.35s $ease,
        border-color 0.35s,
        transform 0.35s $ease;

    &:hover {
        background: rgba($white, 0.07);
        border-color: rgba($gold, 0.45);
        transform: translateY(-4px);

        .why-card__icon {
            background: $gold;
            color: $navy;
        }
    }
    .icon {
        font-size: 24px;
    }

    h3 {
        color: $white;
        font-family: $font-body;
        font-weight: 700;
        font-size: $text-title-sm;
    }

    p {
        margin: 0;
        font-size: $text-body;
        font-weight: 400;
    }
}

.why-card__icon {
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    margin-bottom: 22px;
    border: 1px solid rgba($gold, 0.5);
    border-radius: 16px;
    background: rgba($gold, 0.1);
    color: $gold;
    font-size: $text-icon-lg;
    transition:
        background-color 0.35s,
        color 0.35s;
}

.how-steps {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
    margin-top: 64px;
    padding-top: 48px;
    border-top: 1px solid rgba($white, 0.12);
    list-style: none;

    @media (max-width: $tablet-md) {
        grid-template-columns: 1fr;
    }

    li {
        display: flex;
        gap: 18px;
        align-items: flex-start;
    }

    li > span {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: $gold;
        color: $navy;
        font-family: $font-body;
        font-size: $text-title-sm;
        font-weight: 700;
    }

    strong {
        color: $white;
        font-size: $text-lead;
        font-weight: 600;
    }

    p {
        margin: 2px 0 0;
        font-size: $text-body;
        font-weight: 400;
    }
}
</style>
