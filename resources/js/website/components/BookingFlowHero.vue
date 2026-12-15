<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BookingStepper from './BookingStepper.vue';

defineProps<{
    title: string;
    backHref: string;
    backLabel: string;
    currentStep: number;
    boatSlug?: string | null;
}>();
</script>

<template>
    <div class="flow-hero">
        <div class="container">
            <Link :href="backHref" class="flow-back">
                <i class="icon-arrow-left" aria-hidden="true"></i>
                {{ backLabel }}
            </Link>
            <h1 class="flow-title">{{ title }}</h1>
            <BookingStepper :current="currentStep" :boat-slug="boatSlug" />
        </div>
    </div>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.flow-page {
    padding-bottom: 100px;
}

.flow-hero {
    margin-bottom: 36px;
    padding: 34px 0 30px;
    border-bottom: 1px solid $line;
    background:
        radial-gradient(
            600px 200px at 100% 0%,
            rgba($gold, 0.12),
            transparent 70%
        ),
        $cream-200;

    @media (max-width: $tablet-md) {
        padding: 24px 0 22px;
        margin-bottom: 24px;
    }
}

.flow-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
    font-size: $text-sm;
    font-weight: 500;
    color: $muted;
    text-decoration: none;
    transition:
        color 0.2s,
        gap 0.2s;

    &:hover {
        color: $gold-600;
        gap: 12px;
    }
}

.flow-title {
    margin: 0 0 24px;
    font-family: $font-heading;
    font-size: clamp(1.9rem, 1.4rem + 1.6vw, 2.6rem);
    line-height: 1.15;
    color: $ink;

    @media (max-width: $tablet-md) {
        margin-bottom: 18px;
    }
}

.flow-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 380px;
    gap: 40px;
    align-items: start;

    @media (max-width: $desktop-md) {
        grid-template-columns: minmax(0, 1fr) 340px;
        gap: 28px;
    }

    @media (max-width: $tablet-lg) {
        grid-template-columns: minmax(0, 1fr);
        gap: 24px;
    }
}

.flow-main {
    display: grid;
    gap: 24px;
    min-width: 0;
}

.flow-aside {
    position: sticky;
    top: 96px;

    @media (max-width: $tablet-lg) {
        position: static;
    }
}

.flow-card {
    background: $white;
    border: 1px solid $line;
    border-radius: 18px;
    box-shadow: $shadow;
}

.step-card {
    padding: 34px 36px;
    transition:
        border-color 0.3s,
        box-shadow 0.3s;

    @media (max-width: $tablet-md) {
        padding: 26px 20px;
    }
}

.step-label {
    display: block;
    margin-bottom: 6px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    color: $gold-600;
}

.step-title {
    margin: 0 0 24px;
    font-family: $font-heading;
    font-size: 1.65rem;
    line-height: 1.2;
    color: $ink;

    @media (max-width: $tablet-md) {
        font-size: 1.4rem;
    }
}

.step-intro {
    margin: -12px 0 24px;
    color: $muted;
    font-size: $text-md;
}

.flow-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;

    &--form {
        margin-top: 32px;
        padding-top: 26px;
        border-top: 1px solid $line;
    }

    @media (max-width: $tablet-md) {
        flex-direction: column-reverse;
        align-items: stretch;

        .btn-gold,
        .btn-ghost {
            width: 100%;
            white-space: normal;
        }
    }
}

.btn-ghost {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px;
    border: 0;
    background: transparent;
    color: $navy;
    font-size: $text-sm;
    font-weight: 600;
    text-decoration: none;
    transition: color 0.2s;

    &:hover {
        color: $gold-600;
    }
}

.btn-block {
    width: 100%;
}

.btn-lg {
    padding: 17px 30px;
    font-size: $text-sm;
}

.summary-card {
    overflow: hidden;
    border-radius: 18px;
}

.summary-card__media {
    position: relative;
    aspect-ratio: 16 / 8.5;
    overflow: hidden;

    > img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .chip {
        position: absolute;
        left: 14px;
        top: 14px;
    }
}

.chip--glass {
    background: rgba($navy-900, 0.55);
    color: $white;
    backdrop-filter: blur(8px);
}

.summary-card__body {
    padding: 24px 26px 26px;
}

.summary-card__title {
    margin: 0 0 18px;
    font-family: $font-heading;
    font-size: 1.2rem;
    line-height: 1.3;
    color: $ink;
}

.sum-list,
.sum-lines,
.sum-totals {
    margin: 0;
}

.sum-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 16px;
    padding: 7px 0;
    font-size: $text-body;

    dt {
        color: $muted;

        small {
            display: block;
            font-size: 12px;
            color: $muted;
        }
    }

    dd {
        margin: 0;
        text-align: right;
        color: $ink;
        font-weight: 600;
    }
}

.sum-lines {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid $line;
}

.sum-totals {
    margin-top: 8px;
    padding-top: 10px;
    border-top: 1px solid $line;
}

.sum-row--total {
    dt,
    dd {
        color: $ink;
        font-weight: 600;
        font-size: $text-md;
    }
}

.sum-today {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin: 12px 0 14px;
    padding-top: 14px;
    border-top: 1px solid $line-strong;

    span {
        font-size: $text-md;
        color: $ink;
        font-weight: 500;
    }

    strong {
        font-family: $font-body;
        font-size: 1.9rem;
        color: $gold-600;
        line-height: 1;
    }
}

.sum-note {
    margin: 0 0 18px;
    font-size: 12px;
    line-height: 1.55;
    color: $muted;
    font-style: italic;
}

.sum-edit {
    margin-bottom: 4px;
    font-size: $text-sm;
}

.link-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0;
    border: 0;
    background: none;
    color: $navy;
    font-size: $text-sm;
    font-weight: 500;
    text-decoration: none;
    cursor: pointer;

    &:hover {
        color: $gold-600;
    }
}

.legal {
    margin: 14px 0 0;
    font-size: 12px;
    line-height: 1.6;
    text-align: center;
    color: $muted;

    .link-btn {
        font-size: inherit;
        text-decoration: underline;
    }
}

.state-card {
    max-width: 560px;
    margin: 0 auto;
    padding: 48px 40px;
    text-align: center;

    [class^='icon-'] {
        display: inline-grid;
        place-items: center;
        width: 56px;
        height: 56px;
        margin-bottom: 18px;
        border-radius: 50%;
        background: $cream-100;
        color: $gold-600;
        font-size: $text-icon-lg;
    }

    h2 {
        margin: 0 0 12px;
        font-family: $font-heading;
        font-size: 1.7rem;
    }

    p {
        margin: 0 0 24px;
        color: $muted;
    }
}

.review-card {
    padding: 30px 32px;

    @media (max-width: $tablet-md) {
        padding: 26px 20px;
    }
}

.review-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 14px;

    h3 {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        font-family: $font-heading;
        font-size: 1.25rem;

        [class^='icon-'] {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: $cream-100;
            color: $gold-600;
            font-size: $text-sm;
        }
    }

    .link-btn {
        font-size: $text-sm;
    }
}

.review-boat {
    display: grid;
    grid-template-columns: 200px 1fr;
    gap: 24px;
    align-items: center;
    margin-top: 22px;
    padding: 16px;
    border: 1px solid $line;
    border-radius: $radius;
    background: $cream;

    > img {
        width: 100%;
        aspect-ratio: 4 / 3;
        object-fit: cover;
        border-radius: 10px;
    }

    h3 {
        margin: 10px 0 4px;
        font-family: $font-heading;
        font-size: 1.3rem;
    }

    p {
        margin-bottom: 10px;
        color: $muted;
        font-size: $text-sm;
    }

    @media (max-width: $tablet-md) {
        grid-template-columns: 1fr;
    }
}

.review-boat__meta {
    display: grid;
    gap: 4px;
    margin: 0;
    padding: 0;
    list-style: none;
    font-size: $text-sm;

    li {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    [class^='icon-'] {
        color: $gold-600;
    }
}

.info-list {
    margin: 0;
}

.info-row {
    display: grid;
    grid-template-columns: 170px 1fr;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid $line;
    font-size: $text-md;

    &:last-child {
        border-bottom: 0;
    }

    dt {
        color: $muted;
    }

    dd {
        margin: 0;
        color: $ink;
        overflow-wrap: anywhere;
    }

    @media (max-width: $tablet-md) {
        grid-template-columns: 1fr;
        gap: 2px;
    }
}

.policy-list {
    display: grid;
    gap: 8px;
    margin: 0;
    padding: 0;
    list-style: none;
    font-size: $text-md;

    li {
        display: flex;
        gap: 10px;
        align-items: flex-start;
    }

    [class^='icon-'] {
        margin-top: 4px;
        color: #1f7a4d;
    }
}
</style>
