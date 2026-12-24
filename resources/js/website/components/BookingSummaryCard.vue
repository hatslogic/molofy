<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';
import type { WebsiteAvailabilityMap, WebsiteExperienceDetail } from '@/types';
import {
    calcPrice,
    formatBookingDate,
    formatMoney,
    guestText,
    pricesForDate,
    type BookingDraft,
} from '@/website/utils/bookingPrice';

const { t } = useTranslations();

const props = withDefaults(
    defineProps<{
        boat: WebsiteExperienceDetail;
        draft: BookingDraft;
        availability?: WebsiteAvailabilityMap;
        editHref?: string;
        showMedia?: boolean;
    }>(),
    {
        availability: () => ({}),
        // Vue boolean props default to false unless overridden.
        showMedia: true,
    },
);

const price = computed(() => {
    const prices = pricesForDate(
        props.boat,
        props.availability,
        props.draft.date,
    );

    return calcPrice(
        prices.adultPrice,
        prices.childPrice,
        props.draft,
        props.boat.deposit,
        props.boat,
    );
});

const dateLabel = computed(
    () => formatBookingDate(props.draft.date) || t('Choose a Date'),
);

const coverImage = computed(() => props.boat.gallery[0] ?? '');
</script>

<template>
    <div class="summary-card flow-card">
        <div v-if="showMedia && coverImage" class="summary-card__media">
            <img
                :src="coverImage"
                :alt="boat.name"
                width="800"
                height="425"
                decoding="async"
            />
            <span class="chip chip--glass">{{ boat.typeLabel }}</span>
        </div>

        <div class="summary-card__body">
            <h2 class="summary-card__title">{{ boat.headline }}</h2>

            <dl class="sum-list">
                <div class="sum-row">
                    <dt>{{ t('Date') }}</dt>
                    <dd>
                        <span v-if="draft.date">{{ dateLabel }}</span>
                        <span v-else class="muted">{{
                            t('Choose a Date')
                        }}</span>
                    </dd>
                </div>
                <div class="sum-row">
                    <dt>{{ t('Guests') }}</dt>
                    <dd>{{ guestText(draft, boat) }}</dd>
                </div>
                <div class="sum-row">
                    <dt>{{ t('Time') }}</dt>
                    <dd>{{ boat.time }}</dd>
                </div>
                <div class="sum-row">
                    <dt>{{ t('Departure') }}</dt>
                    <dd>{{ boat.location }}</dd>
                </div>
            </dl>

            <dl class="sum-lines">
                <div
                    v-for="line in price.lines"
                    :key="line.label"
                    class="sum-row"
                >
                    <dt>
                        {{ line.label }}
                        <small>{{ line.detail }}</small>
                    </dt>
                    <dd>{{ formatMoney(line.amount) }}</dd>
                </div>
            </dl>

            <dl class="sum-totals">
                <div class="sum-row sum-row--total">
                    <dt>{{ t('Total Price') }}</dt>
                    <dd>{{ formatMoney(price.total) }}</dd>
                </div>
                <div class="sum-row">
                    <dt>
                        {{
                            t('Online Deposit ({label})', {
                                label: price.depositLabel,
                            })
                        }}
                    </dt>
                    <dd>{{ formatMoney(price.deposit) }}</dd>
                </div>
                <div class="sum-row">
                    <dt>{{ t('Pay on Board (Cash or Card)') }}</dt>
                    <dd>{{ formatMoney(price.onBoard) }}</dd>
                </div>
            </dl>

            <div class="sum-today">
                <span>{{ t('Due Today') }}</span>
                <strong>{{ formatMoney(price.deposit) }}</strong>
            </div>

            <p class="sum-note">
                {{
                    t(
                        'Prices may change month to month. The final price is shown when you book. All prices are final — there are no extra charges.',
                    )
                }}
            </p>

            <Link v-if="editHref" :href="editHref" class="link-btn sum-edit">
                <i class="icon-edit" aria-hidden="true"></i>
                {{ t('Edit Booking') }}
            </Link>

            <slot />
        </div>
    </div>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.flow-card {
    background: $white;
    border: 1px solid $line;
    border-radius: 18px;
    box-shadow: $shadow;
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
</style>
