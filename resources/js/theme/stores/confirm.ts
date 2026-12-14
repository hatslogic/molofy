import { defineStore } from 'pinia';
import { ref } from 'vue';
import type { ConfirmOptions } from '@/types/confirm';

/**
 * Shared state of the app-wide confirm dialog; `ConfirmDialog` renders it once in the layout.
 */
export const useConfirmStore = defineStore('confirm', () => {
    const isOpen = ref(false);
    const options = ref<ConfirmOptions>({
        title: '',
        confirmText: '',
        cancelText: '',
    });

    let resolver: ((confirmed: boolean) => void) | null = null;

    /**
     * Open the dialog and resolve to true only when the user confirms.
     */
    const ask = (confirmOptions: ConfirmOptions): Promise<boolean> => {
        resolver?.(false);
        options.value = confirmOptions;
        isOpen.value = true;

        return new Promise((resolve) => {
            resolver = resolve;
        });
    };

    /**
     * Close the dialog and resolve the pending question with the given answer.
     */
    const settle = (confirmed: boolean): void => {
        isOpen.value = false;
        resolver?.(confirmed);
        resolver = null;
    };

    return { isOpen, options, ask, settle };
});
