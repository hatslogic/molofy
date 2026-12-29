<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useTranslations } from '@/composables/useTranslations';
import BoatGrid from './BoatGrid.vue';
import EmphasisText from './EmphasisText.vue';
import { index as boatsIndex } from '@/routes/boats';
import type { WebsiteExperienceCard } from '@/types';

defineProps<{
    boats: WebsiteExperienceCard[];
}>();

const { t } = useTranslations();
</script>

<template>
    <section
        v-if="boats.length"
        class="section related"
        aria-labelledby="relatedTitle"
    >
        <div class="container">
            <div class="section-head section-head--split">
                <div>
                    <span class="eyebrow">{{ t('More Experiences') }}</span>
                    <h2 class="section-title" id="relatedTitle">
                        <EmphasisText
                            :text="t('You might <em>also like</em>')"
                        />
                    </h2>
                </div>
                <Link :href="boatsIndex()" class="btn-outline btn-sm">
                    {{ t('View All Boats') }}
                    <i class="icon-arrow-right" aria-hidden="true"></i>
                </Link>
            </div>

            <BoatGrid :boats="boats" />
        </div>
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.related {
    padding-top: 60px;
    background: $cream-200;
}

.section-head--split {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 32px;
    max-width: none;
    margin-bottom: 48px;

    > div:first-child {
        max-width: 560px;
    }

    @media (max-width: $tablet-lg) {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
