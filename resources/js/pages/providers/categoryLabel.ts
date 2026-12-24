import type { ProviderBoatCategory } from '@/types/provider';

/**
 * Build a category label with its age range when available.
 */
export function categoryLabel(category: ProviderBoatCategory): string {
    if (category.min_age !== null && category.max_age !== null) {
        return `${category.name} (${category.min_age}–${category.max_age})`;
    }

    if (category.min_age !== null) {
        return `${category.name} (${category.min_age}+)`;
    }

    if (category.max_age !== null) {
        return `${category.name} (0–${category.max_age})`;
    }

    return category.name;
}
