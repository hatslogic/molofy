<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import BoatGrid from './BoatGrid.vue';
import SectionHead from './SectionHead.vue';
import { index as boatsIndex } from '@/routes/boats';
import type {
    WebsiteBoatIndexFilters,
    WebsiteExperienceCard,
} from '@/types';

const props = withDefaults(
    defineProps<{
        boats?: WebsiteExperienceCard[];
        filters?: WebsiteBoatIndexFilters;
    }>(),
    {
        boats: () => [],
        filters: () => ({ date: null, guests: null }),
    },
);

const list = computed(() => props.boats);
const isEmpty = computed(() => list.value.length === 0);
const hasSearch = computed(
    () => Boolean(props.filters?.date) || Boolean(props.filters?.guests),
);
</script>

<template>
    <section class="section boats-list" aria-labelledby="boatsListTitle">
        <div class="container">
            <SectionHead
                eyebrow="Our boats"
                title-id="boatsListTitle"
                heading-tag="h1"
                title-html="Choose your day <em>on the water</em>"
                text="From full-day island trips to private yacht charters – find the right experience for your day."
            />

            <BoatGrid v-if="!isEmpty" :boats="list" />

            <div v-else class="empty-state card">
                <i
                    class="icon-compass empty-state__icon"
                    aria-hidden="true"
                ></i>
                <h3>
                    {{
                        hasSearch
                            ? 'No boats match your search'
                            : 'No boats available yet'
                    }}
                </h3>
                <p>
                    {{
                        hasSearch
                            ? 'Try a different date or fewer guests.'
                            : 'Check back soon for new experiences.'
                    }}
                </p>
                <Link
                    v-if="hasSearch"
                    :href="boatsIndex()"
                    class="btn-outline btn-sm"
                >
                    Reset search
                </Link>
            </div>
        </div>
    </section>
</template>

<style lang="scss">
@use '../scss/variables' as *;

.boats-list {
    padding-top: 24px;
}

.empty-state {
    max-width: 560px;
    margin: 40px auto;
    padding: 48px 40px;
    text-align: center;
    background: $white;
    border: 1px solid $line;
    border-radius: 18px;
}

.empty-state__icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 56px;
    height: 56px;
    margin: 0 auto 18px;
    border-radius: 50%;
    background: $cream-100;
    color: $gold-600;
    font-size: $text-icon-lg;
}

.empty-state h3 {
    margin: 0 0 10px;
    font-family: $font-heading;
    font-size: $text-title-md;
    color: $ink;
}

.empty-state p {
    margin: 0 0 20px;
    color: $muted;
}
</style>
