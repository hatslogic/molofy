import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ProviderController from '@/actions/App/Modules/Provider/Http/Controllers/ProviderController';
import { useConfirm } from '@/composables/useConfirm';
import { useTranslations } from '@/composables/useTranslations';

/**
 * Renew a provider's scan link and PIN from the page, so the list reload survives the cards re-rendering.
 */
export function useProviderRenewal(onRenewed: () => void) {
    const { t } = useTranslations();
    const { confirm } = useConfirm();

    const renewingId = ref<number | null>(null);

    /**
     * Confirm and renew the scan link and PIN, then reload the list.
     */
    const renew = async (providerId: number): Promise<void> => {
        const confirmed = await confirm({
            title: t('Renew Scan Link And PIN'),
            message: t(
                'Renewing Invalidates The Current Scan Link And PIN. Continue?',
            ),
            confirmText: t('Renew'),
        });

        if (!confirmed) {
            return;
        }

        router.post(
            ProviderController.regenerateScanAccess.url(providerId),
            {},
            {
                only: ['providers'],
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    renewingId.value = providerId;
                },
                onSuccess: onRenewed,
                onFinish: () => {
                    renewingId.value = null;
                },
            },
        );
    };

    return { renewingId, renew };
}
