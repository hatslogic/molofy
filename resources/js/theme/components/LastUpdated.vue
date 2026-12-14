<script setup lang="ts">
import { computed } from 'vue';
import { useTranslations } from '@/composables/useTranslations';

const props = defineProps<{
    setting?: {
        updated_at: string | null;
        updated_by_name: string | null;
    } | null;
}>();

const { t, locale } = useTranslations();

const text = computed(() => {
    if (!props.setting?.updated_at) {
        return null;
    }

    const updatedAt = new Date(props.setting.updated_at);
    const format = (options: Intl.DateTimeFormatOptions) =>
        new Intl.DateTimeFormat(locale.value.replace('_', '-'), options).format(
            updatedAt,
        );
    const values = {
        date: format({ dateStyle: 'long' }),
        time: format({ timeStyle: 'short' }),
    };

    // Keep {name} unreplaced so the template can show it in bold.
    return (
        props.setting.updated_by_name
            ? t('Last updated by {name} on {date}, at {time}.', values)
            : t('Last updated on {date}, at {time}.', values)
    ).split('{name}');
});
</script>

<template>
    <p v-if="text" class="text-muted small mt-2 mb-0">
        {{ text[0] }}
        <strong v-if="text.length > 1" class="text-body">
            {{ setting?.updated_by_name }}
        </strong>
        {{ text[1] }}
    </p>
</template>
