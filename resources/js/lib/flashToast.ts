import { router } from '@inertiajs/vue3';
import type { FlashToast } from '@/types/ui';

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

export async function showToast(data: FlashToast): Promise<void> {
    if (typeof document === 'undefined') {
        return;
    }

    const { default: Toast } = await import('bootstrap/js/dist/toast');

    const el = document.createElement('div');
    el.className = `toast align-items-center text-bg-${data.type === 'error' ? 'danger' : data.type} border-0`;
    el.setAttribute('role', 'alert');

    const wrapper = document.createElement('div');
    wrapper.className = 'd-flex';

    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = data.message;

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'btn-close btn-close-white me-2 m-auto';
    closeButton.setAttribute('data-bs-dismiss', 'toast');
    closeButton.setAttribute('aria-label', 'Close');

    wrapper.append(body, closeButton);
    el.appendChild(wrapper);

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
