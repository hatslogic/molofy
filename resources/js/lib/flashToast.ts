import { router } from '@inertiajs/vue3';
import type { FlashToast } from '@/types/ui';

const TOAST_TYPES = ['success', 'info', 'warning', 'error'] as const;

let container: HTMLElement | null = null;

function getContainer(): HTMLElement {
    if (container && document.body.contains(container)) {
        return container;
    }

    container = document.createElement('div');
    container.className = 'toast-container position-fixed top-0 end-0 p-3';
    container.style.zIndex = '1090';
    document.body.appendChild(container);

    return container;
}

function toastTone(type: string): FlashToast['type'] {
    return TOAST_TYPES.includes(type as FlashToast['type'])
        ? (type as FlashToast['type'])
        : 'info';
}

export async function showToast(data: FlashToast): Promise<void> {
    if (typeof document === 'undefined') {
        return;
    }

    const { default: Toast } = await import('bootstrap/js/dist/toast');
    const tone = toastTone(data.type);

    const el = document.createElement('div');
    el.className = `toast align-items-center text-bg-${tone === 'error' ? 'danger' : tone} border-0`;
    el.setAttribute('role', 'alert');

    const row = document.createElement('div');
    row.className = 'd-flex';

    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = data.message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close btn-close-white me-2 m-auto';
    close.setAttribute('data-bs-dismiss', 'toast');
    close.setAttribute('aria-label', 'Close');

    row.append(body, close);
    el.appendChild(row);

    getContainer().appendChild(el);
    const toast = new Toast(el, { delay: 5000 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
}

/**
 * Listen for Inertia flash toasts in the browser only.
 *
 * Bootstrap's toast module touches `document` at import time, so it must not
 * load during Inertia SSR warmup.
 */
export function initializeFlashToast(): void {
    if (typeof window === 'undefined') {
        return;
    }

    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        void showToast(data);
    });
}
