/**
 * Smooth-scroll to the element matching the URL hash (or a provided hash).
 */
export function scrollToHash(hash: string = window.location.hash): void {
    if (!hash || hash === '#') {
        return;
    }

    const id = decodeURIComponent(hash.replace(/^#/, ''));

    requestAnimationFrame(() => {
        document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });
    });
}
