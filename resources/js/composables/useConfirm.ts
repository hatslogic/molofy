import { useTranslations } from '@/composables/useTranslations';
import { useConfirmStore } from '@/theme/stores/confirm';
import type { ConfirmRequest } from '@/types/confirm';

/**
 * Ask the user to confirm an action; resolves to true only when confirmed.
 */
export function useConfirm() {
    const { t } = useTranslations();
    const store = useConfirmStore();

    /**
     * Show the confirm dialog with translated default button labels.
     */
    const confirm = (request: ConfirmRequest): Promise<boolean> =>
        store.ask({
            confirmText: t('Confirm'),
            cancelText: t('Cancel'),
            ...request,
        });

    /**
     * Show a red confirm dialog for a destructive action.
     */
    const confirmDelete = (
        message: string,
        title: string = t('Delete'),
    ): Promise<boolean> =>
        confirm({
            title,
            message,
            confirmText: t('Delete'),
            variant: 'danger',
        });

    return { confirm, confirmDelete };
}
