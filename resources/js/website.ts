import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import piniaPluginPersistedstate from 'pinia-plugin-persistedstate';
import type { App } from 'vue';
import ThemeWebsiteLayout from '@/website/layouts/ThemeWebsiteLayout.vue';

// Emit local woff2 into the build so blade Vite::asset() + inline @font-face can resolve them.
import.meta.glob('../fonts/website/**/*.{woff,woff2,ttf}', {
    eager: true,
    query: '?url',
    import: 'default',
});

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: () => ThemeWebsiteLayout,
    withApp: (app: App) => {
        const pinia = createPinia();
        pinia.use(piniaPluginPersistedstate);
        app.use(pinia);
    },
    progress: {
        color: '#d4a63c',
    },
});
