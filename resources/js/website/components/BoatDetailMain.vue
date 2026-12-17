<script setup lang="ts">
import { computed, ref } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import type { WebsiteExperienceDetail } from '@/types';
import { depositLabel } from '@/website/utils/bookingPrice';

const props = defineProps<{
    boat: WebsiteExperienceDetail;
}>();

const { t } = useTranslations();

const descriptionOpen = ref(false);

const depositNote = computed(() =>
    t(
        'Pay a {deposit} deposit online to secure your booking, and settle the remainder with the provider before boarding. Prices are seasonal and may change from month to month – the final price is shown at booking, with no extras.',
        { deposit: depositLabel(props.boat.deposit) },
    ),
);

function toggleDescription(): void {
    descriptionOpen.value = !descriptionOpen.value;
}
</script>

<template>
    <article class="detail-main">
        <header class="detail-head">
            <span class="badge-navy">{{ boat.typeLabel }}</span>
            <h1 class="detail-title">{{ boat.headline }}</h1>
            <p class="detail-loc">
                <i class="icon-map-pin" aria-hidden="true"></i>
                {{ boat.departure }}
            </p>
        </header>

        <ul class="detail-facts">
            <li>
                <i class="icon-tag" aria-hidden="true"></i>
                <div class="detail-facts__text">
                    <span>{{ t('Price') }}</span>
                    <strong
                        >{{ boat.priceAdult }}
                        <small>{{ t('/ Person') }}</small></strong
                    >
                </div>
            </li>
            <li>
                <i class="icon-clock" aria-hidden="true"></i>
                <div class="detail-facts__text">
                    <span>{{ t('Time') }}</span>
                    <strong
                        >{{ boat.time }}
                        <small>{{ boat.duration }}</small></strong
                    >
                </div>
            </li>
            <li>
                <i class="icon-users" aria-hidden="true"></i>
                <div class="detail-facts__text">
                    <span>{{ t('Max. Guests') }}</span>
                    <strong>{{
                        t('{count} People', { count: boat.capacity })
                    }}</strong>
                </div>
            </li>
            <li>
                <i class="icon-globe" aria-hidden="true"></i>
                <div class="detail-facts__text">
                    <span>{{ t('Languages') }}</span>
                    <strong>{{ boat.languages.join(' · ') }}</strong>
                </div>
            </li>
        </ul>

        <section class="detail-section">
            <h2>{{ boat.name }}</h2>
            <p class="lead">{{ boat.intro }}</p>
            <div
                class="readmore"
                :class="{ 'is-open': descriptionOpen }"
                id="readMore"
            >
                <p v-for="(paragraph, index) in boat.description" :key="index">
                    {{ paragraph }}
                </p>
            </div>
            <button
                type="button"
                class="link-btn readmore-toggle"
                :aria-expanded="descriptionOpen"
                aria-controls="readMore"
                @click="toggleDescription"
            >
                {{ descriptionOpen ? t('Show Less') : t('Read More') }}
                <i class="icon-chevron-down" aria-hidden="true"></i>
            </button>
        </section>

        <section v-if="boat.itinerary?.length" class="detail-section">
            <h2>{{ t('Itinerary / Stops') }}</h2>
            <ol class="itinerary">
                <li v-for="stop in boat.itinerary" :key="stop">{{ stop }}</li>
            </ol>
        </section>

        <section class="detail-section">
            <div class="checklists">
                <div>
                    <h2>{{ t('What’s Included') }}</h2>
                    <ul class="checklist">
                        <li v-for="item in boat.included" :key="item">
                            <i class="icon-check" aria-hidden="true"></i>
                            {{ item }}
                        </li>
                    </ul>
                </div>
                <div v-if="boat.bring?.length">
                    <h2>{{ t('What to Bring') }}</h2>
                    <ul class="checklist checklist--muted">
                        <li v-for="item in boat.bring" :key="item">
                            <i class="icon-check" aria-hidden="true"></i>
                            {{ item }}
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="detail-section">
            <h2>{{ t('Key Facts') }}</h2>
            <dl class="specs">
                <div
                    v-for="(value, label) in boat.specs"
                    :key="label"
                    class="spec"
                >
                    <dt>{{ t(label) }}</dt>
                    <dd>{{ value }}</dd>
                </div>
                <div class="spec">
                    <dt>{{ t('Maximum Capacity') }}</dt>
                    <dd>
                        {{
                            t('Up to {count} Guests', { count: boat.capacity })
                        }}
                    </dd>
                </div>
            </dl>
        </section>

        <section v-if="boat.amenities.length" class="detail-section">
            <h2>{{ t('Equipment & Amenities') }}</h2>
            <ul class="amenities">
                <li v-for="item in boat.amenities" :key="item.label">
                    <i :class="`icon-${item.icon}`" aria-hidden="true"></i>
                    <span>{{ item.label }}</span>
                </li>
            </ul>
        </section>

        <section v-if="boat.requirements?.length" class="detail-section">
            <h2>{{ t('Participation Requirements') }}</h2>
            <ul class="guidelines">
                <li v-for="item in boat.requirements" :key="item">
                    <i class="icon-check-circle" aria-hidden="true"></i>
                    <span>{{ item }}</span>
                </li>
            </ul>
        </section>

        <section class="detail-section">
            <h2>{{ t('Time, Duration & Prices') }}</h2>
            <div class="table-wrap">
                <table class="options-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ t('Time') }}</th>
                            <th scope="col">{{ t('Duration') }}</th>
                            <th scope="col">
                                {{ boat.adultLabel || t('Adults')
                                }}<span v-if="boat.adultAgeRange">
                                    ({{ boat.adultAgeRange }})</span
                                >
                            </th>
                            <th scope="col">
                                {{ boat.childLabel || t('Children')
                                }}<span v-if="boat.childAgeRange">
                                    ({{ boat.childAgeRange }})</span
                                >
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">{{ boat.time }}</th>
                            <td>{{ boat.duration }}</td>
                            <td>
                                <strong>{{ boat.priceAdult }}</strong>
                                <span class="muted">
                                    {{
                                        t('per {category}', {
                                            category: (
                                                boat.adultLabel || t('Adult')
                                            ).toLowerCase(),
                                        })
                                    }}
                                </span>
                            </td>
                            <td>
                                {{ boat.priceChild }}
                                <span class="muted">
                                    {{
                                        t('per {category}', {
                                            category: (
                                                boat.childLabel || t('Child')
                                            ).toLowerCase(),
                                        })
                                    }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="note">
                <i class="icon-info" aria-hidden="true"></i>
                {{ depositNote }}
            </p>
        </section>

        <section class="detail-section">
            <h2>{{ t('Important Information & Notes') }}</h2>
            <ul class="guidelines">
                <li v-for="item in boat.guidelines" :key="item">
                    <i class="icon-check-circle" aria-hidden="true"></i>
                    <span>{{ t(item) }}</span>
                </li>
            </ul>
            <div class="policy">
                <h3>
                    <i class="icon-cloud-sun" aria-hidden="true"></i>
                    {{ t('Weather & Cancellation') }}
                </h3>
                <ul>
                    <li v-for="item in boat.policy" :key="item">
                        {{ t(item) }}
                    </li>
                </ul>
            </div>
        </section>
    </article>
</template>

<style lang="scss">
@use '../scss/variables' as *;

$success: #1f7a4d;
$success-bg: #e8f6ee;

.badge-navy {
    display: inline-block;
    padding: 5px 12px;
    border-radius: $radius-sm;
    background: $navy;
    color: $gold-300;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
}

.detail-head {
    margin-bottom: 28px;
}

.detail-title {
    margin: 18px 0 14px;
    font-family: $font-heading;
    font-size: clamp(2rem, 1.4rem + 2vw, 2.9rem);
    line-height: 1.12;
    color: $ink;
}

.detail-loc {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 8px;
    color: $muted;
}

.detail-meta {
    margin: 0;
    color: $muted;
    font-size: $text-sm;
}

.detail-facts {
    display: flex;
    flex-wrap: wrap;
    margin: 0 0 16px;
    padding: 0;
    list-style: none;
    border: 1px solid $line;
    border-radius: $radius;
    background: $white;

    li {
        display: flex;
        flex: 1 1 25%;
        align-items: center;
        gap: 12px;
        min-width: 0;
        padding: 18px 20px;

        @media (max-width: $desktop-md) {
            flex: 1 1 50%;
        }

        @media (max-width: $mobile-md) {
            padding: 14px;
        }
    }

    li + li {
        border-left: 1px solid $line;
    }

    @media (max-width: $desktop-md) {
        li:nth-child(odd) {
            border-left: 0;
        }

        li:nth-child(n + 3) {
            border-top: 1px solid $line;
        }
    }

    [class^='icon-'] {
        flex-shrink: 0;
        color: $gold-600;
        font-size: $text-icon-md;
    }

    &__text {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    span {
        font-size: 12px;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: $muted;
    }

    strong {
        font-size: 16px;
        line-height: 1.35;
        color: $ink;
    }

    small {
        font-weight: 400;
        color: $muted;
        white-space: nowrap;
    }
}

.detail-section {
    padding: 40px 0;
    border-bottom: 1px solid $line;

    @media (max-width: $tablet-md) {
        padding: 32px 0;
    }

    &:last-child {
        border-bottom: 0;
    }

    h2 {
        margin: 0 0 18px;
        font-family: $font-heading;
        font-size: 1.7rem;
        color: $ink;
    }
}

.readmore {
    position: relative;
    max-height: 84px;
    overflow: hidden;
    transition: max-height 0.6s $ease;

    &::after {
        content: '';
        position: absolute;
        inset: auto 0 0;
        height: 60px;
        background: linear-gradient(180deg, rgba($cream, 0), $cream);
        transition: opacity 0.3s;
    }

    &.is-open {
        max-height: 800px;

        &::after {
            opacity: 0;
        }
    }

    p {
        margin: 0 0 1em;
        color: $text;
    }
}

.readmore-toggle {
    margin-top: 6px;
    font-size: $text-sm;

    [class^='icon-'] {
        transition: transform 0.3s;
    }

    &[aria-expanded='true'] [class^='icon-'] {
        transform: rotate(180deg);
    }
    &:hover {
        text-decoration: none;
        color: $black;
    }
}

.link-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0;
    border: 0;
    background: none;
    color: $gold-600;
    font-weight: 600;
    font-size: inherit;
    text-decoration: underline;
    text-decoration-color: transparent;
    text-underline-offset: 3px;
    cursor: pointer;

    &:hover {
        text-decoration-color: currentColor;
    }
}

.itinerary {
    position: relative;
    display: grid;
    gap: 18px;
    margin: 0;
    padding: 0;
    list-style: none;
    counter-reset: stop;

    &::before {
        content: '';
        position: absolute;
        top: 18px;
        bottom: 18px;
        left: 17px;
        border-left: 2px dashed $gold-300;
    }

    li {
        position: relative;
        display: flex;
        align-items: center;
        gap: 18px;
        font-weight: 500;
        color: $navy;
        counter-increment: stop;

        &::before {
            content: counter(stop);
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: $navy;
            color: $gold;
            font-family: $font-body;
            font-size: $text-sm;
            font-weight: 600;
        }
    }
}

.checklists {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 32px;
}

.checklist {
    display: grid;
    gap: 12px;
    margin: 0;
    padding: 0;
    list-style: none;

    li {
        display: flex;
        align-items: center;
        gap: 12px;
        color: $ink;
    }

    [class^='icon-'] {
        display: grid;
        place-items: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: $success-bg;
        color: $success;
        font-size: 12px;
    }

    &--muted [class^='icon-'] {
        background: $cream-100;
        color: $gold-600;
    }
}

.specs {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    margin: 0;
    border: 1px solid $line;
    border-radius: $radius;
    background: $white;
    overflow: hidden;

    @media (max-width: $mobile-md) {
        grid-template-columns: 1fr;
    }
}

.spec {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 20px;
    border-bottom: 1px solid $line;

    &:nth-child(odd) {
        border-right: 1px solid $line;

        @media (max-width: $mobile-md) {
            border-right: 0;
        }
    }

    dt {
        color: $muted;
        font-size: $text-sm;
    }

    dd {
        margin: 0;
        color: $ink;
        font-weight: 500;
        font-size: $text-sm;
        text-align: right;
    }
}

.amenities {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 14px;
    margin: 0;
    padding: 0;
    list-style: none;

    @media (max-width: $mobile-md) {
        grid-template-columns: 1fr;
    }

    li {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 16px;
        border: 1px solid $line;
        border-radius: $radius;
        background: $white;
        color: $ink;
        font-size: 14.5px;
        transition:
            border-color 0.25s,
            transform 0.25s $ease;

        &:hover {
            border-color: $gold-300;
            transform: translateX(3px);
        }
    }

    [class^='icon-'] {
        display: grid;
        place-items: center;
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: $cream-100;
        color: $gold-600;
        font-size: $text-icon-md;
    }
}

.table-wrap {
    overflow-x: auto;
    border: 1px solid $line;
    border-radius: $radius;
    background: $white;
}

.options-table {
    width: 100%;
    border-collapse: collapse;
    font-size: $text-sm;
    min-width: 520px;

    th,
    td {
        padding: 14px 18px;
        text-align: left;
        border-bottom: 1px solid $line;
    }

    thead th {
        background: $cream-200;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: $navy-700;
    }

    tbody tr:last-child > * {
        border-bottom: 0;
    }

    tbody th {
        color: $ink;
        font-weight: 600;
    }
}

.note {
    display: flex;
    gap: 10px;
    margin: 22px 0 0;
    padding: 14px 18px;
    border-radius: $radius;
    background: rgba($navy, 0.05);
    font-size: $text-sm;
    color: $text;

    [class^='icon-'] {
        margin-top: 3px;
        color: $navy;
    }
}

.guidelines {
    display: grid;
    gap: 14px;
    margin: 0;
    padding: 0;
    list-style: none;

    li {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        color: $text;
    }

    [class^='icon-'] {
        margin-top: 4px;
        color: $success;
    }
}

.policy {
    margin-top: 28px;
    padding: 22px 24px;
    border-left: 3px solid $gold;
    border-radius: 0 $radius $radius 0;
    background: $white;

    h3 {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 12px;
        font-size: 1.2rem;
        color: $ink;

        [class^='icon-'] {
            color: $gold-600;
        }
    }

    ul {
        display: grid;
        gap: 6px;
        margin: 0;
        padding-left: 20px;
        font-size: 14.5px;
        color: $text;
    }
}
</style>
