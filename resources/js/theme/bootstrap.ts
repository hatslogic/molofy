import { createBootstrap } from 'bootstrap-vue-next';
import { createPinia } from 'pinia';
import piniaPluginPersistedstate from 'pinia-plugin-persistedstate';
import type { App } from 'vue';

/**
 * Register theme plugins and a global `can()` permission helper.
 */
export function setupThemeApp(app: App): void {
    const pinia = createPinia();
    pinia.use(piniaPluginPersistedstate);
    app.use(pinia);
    app.use(createBootstrap());

    app.config.globalProperties.can = function (permission: string): boolean {
        return this.$page?.props?.auth?.permissions?.includes(permission) ?? false;
    };
}
