import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { update } from '@/routes/locale';
import type { LocaleDirection, SupportedLocale, TranslationMap } from '@/types';

type ReplacementValues = Record<string, string | number>;

const fallbackLocale = 'en';

const localeModules = import.meta.glob<TranslationMap>(
    '../../../app/Modules/*/lang/*.json',
    {
        eager: true,
        import: 'default',
    },
);

const translationsByLocale: Record<string, TranslationMap> = {};

const localeEntries = Object.entries(localeModules).sort(([left], [right]) => {
    const leftCore = left.includes('/Core/lang/') ? 0 : 1;
    const rightCore = right.includes('/Core/lang/') ? 0 : 1;

    return leftCore - rightCore || left.localeCompare(right);
});

for (const [path, messages] of localeEntries) {
    const match = /\/([^/]+)\.json$/.exec(path);

    if (match?.[1]) {
        translationsByLocale[match[1]] = {
            ...translationsByLocale[match[1]],
            ...messages,
        };
    }
}

function applyDocumentLocale(code: string, dir: LocaleDirection): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.lang = code.replace('_', '-');
    document.documentElement.dir = dir;
}

export function useTranslations() {
    const page = usePage();

    const locale = computed<string>(
        () => (page.props.locale as string | undefined) ?? 'de',
    );

    const locales = computed<SupportedLocale[]>(
        () => (page.props.locales as SupportedLocale[] | undefined) ?? [],
    );

    const translations = computed<TranslationMap>(() => {
        const fallback = translationsByLocale[fallbackLocale] ?? {};
        const active =
            locale.value === fallbackLocale
                ? {}
                : (translationsByLocale[locale.value] ?? {});

        return { ...fallback, ...active };
    });

    const direction = computed<LocaleDirection>(() => {
        const active = locales.value.find((item) => item.code === locale.value);

        return active?.dir ?? 'ltr';
    });

    function t(key: string, replacements?: ReplacementValues): string {
        const message = translations.value[key] ?? key;

        if (!replacements) {
            return message;
        }

        return message.replace(
            /:([a-zA-Z0-9_]+)|\{([a-zA-Z0-9_]+)\}/g,
            (
                full,
                colonKey: string | undefined,
                braceKey: string | undefined,
            ) => {
                const param = colonKey ?? braceKey;

                return param !== undefined && Object.hasOwn(replacements, param)
                    ? String(replacements[param])
                    : full;
            },
        );
    }

    function setLocale(targetLocale: string): void {
        if (targetLocale === locale.value) {
            return;
        }

        router.post(
            update.url(),
            { locale: targetLocale },
            {
                preserveScroll: true,
                preserveState: false,
                onSuccess: () => {
                    const matched = locales.value.find(
                        (item) => item.code === targetLocale,
                    );
                    applyDocumentLocale(targetLocale, matched?.dir ?? 'ltr');
                },
            },
        );
    }

    return {
        locale,
        locales,
        direction,
        translations,
        t,
        setLocale,
    };
}
