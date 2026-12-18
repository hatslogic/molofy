<script setup lang="ts">
import { useTranslations } from '@/composables/useTranslations';
import type { WebsiteExperienceCard } from '@/types';
import BoatGrid from './BoatGrid.vue';
import SectionHead from './SectionHead.vue';

const { t } = useTranslations();

withDefaults(
    defineProps<{
        boats?: WebsiteExperienceCard[];
    }>(),
    {
        boats: () => [],
    },
);
</script>

<template>
    <section class="section boats" id="boats" aria-labelledby="boatsTitle">
        <div class="container">
            <SectionHead
                :eyebrow="t('Our Boats')"
                title-id="boatsTitle"
                :title-html="t('Choose your day <em>on the water</em>')"
                :text="
                    t(
                        'From full-day island trips to private yacht charters – find the right experience for your day.',
                    )
                "
            />

            <BoatGrid :boats="boats" />
        </div>
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.boats {
    background: linear-gradient(180deg, $cream 0%, $cream-200 100%);
}
</style>
