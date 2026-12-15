import { createInertiaApp } from '@inertiajs/vue3';
import ThemeAppLayout from '@/theme/layouts/ThemeAppLayout.vue';
import ThemeAuthLayout from '@/theme/layouts/ThemeAuthLayout.vue';
import ThemeWebsiteLayout from '@/website/layouts/ThemeWebsiteLayout.vue';
import { setupThemeApp } from '@/theme/bootstrap';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('website/'):
                return ThemeWebsiteLayout;
            case name.startsWith('auth/'):
                return ThemeAuthLayout;
            default:
                return ThemeAppLayout;
        }
    },
    withApp: (app, { page }) => {
        if (!page.component.startsWith('website/')) {
            setupThemeApp(app);
        }

        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
});
