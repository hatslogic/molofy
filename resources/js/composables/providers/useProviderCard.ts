import { onBeforeUnmount, ref } from 'vue';
import { copyToClipboard } from '@/lib/clipboard';

const COPIED_RESET_MS = 2000;

/**
 * Manage scan link copy confirmation and PIN visibility for a provider card or modal.
 */
export function useProviderCard() {
    const pinVisible = ref(false);
    const copied = ref(false);

    let copiedTimer: ReturnType<typeof setTimeout> | undefined;

    onBeforeUnmount(() => clearTimeout(copiedTimer));

    /**
     * Toggle between the masked and the plain PIN.
     */
    const togglePin = (): void => {
        pinVisible.value = !pinVisible.value;
    };

    /**
     * Copy the private scan link to the clipboard and flash a short confirmation.
     */
    const copyLink = async (link: string): Promise<void> => {
        if (!(await copyToClipboard(link))) {
            return;
        }

        copied.value = true;
        clearTimeout(copiedTimer);
        copiedTimer = setTimeout(() => {
            copied.value = false;
        }, COPIED_RESET_MS);
    };

    return { pinVisible, copied, togglePin, copyLink };
}
