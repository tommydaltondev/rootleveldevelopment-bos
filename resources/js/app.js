import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

// Pages set their own full titles (see Games/*/meta.js); this is the fallback.
const siteName = 'Classroom Games';

createInertiaApp({
    title: (title) => title || siteName,
    resolve: (name) => {
        // "Menu" -> ./Pages/Menu.vue; "Salamis/Pages/Teacher/Game" -> ./Games/Salamis/Pages/Teacher/Game.vue
        // (same lookup as config/inertia.php)
        const pages = import.meta.glob(['./Pages/**/*.vue', './Games/*/Pages/**/*.vue'], { eager: true });
        return pages[`./Pages/${name}.vue`] ?? pages[`./Games/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#2563eb',
    },
});
