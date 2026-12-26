import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import PageLoadingOverlay from './Components/Common/PageLoadingOverlay.vue';
import { initPageTransition } from './composables/usePageTransition';

const appName = import.meta.env.VITE_APP_NAME || 'Inspection Vision';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        initPageTransition();
        const app = createApp({
            render: () => [h(App, props), h(PageLoadingOverlay)],
        })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);

        el.removeAttribute('data-page');
        return app;
    },
    progress: false,
});
