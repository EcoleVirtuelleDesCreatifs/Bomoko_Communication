import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
// Bootstrap : seuls le menu déroulant et le panneau latéral sont utilisés (attributs data-bs-*)
import Dropdown from 'bootstrap/js/dist/dropdown';
import Offcanvas from 'bootstrap/js/dist/offcanvas';
import { ensureCsrf } from './utils';

window.bootstrap = { Dropdown, Offcanvas };

// Les pages publiques sont servies depuis le cache, sans cookie de session : la session et le
// jeton XSRF sont demandés au premier champ de formulaire touché ; chaque envoi l'attend aussi.
document.addEventListener('focusin', (e) => {
    if (e.target?.closest?.('form') && !e.target.closest('[role="search"]')) ensureCsrf();
});

import SiteLayout from './Layouts/SiteLayout.vue';

// window.gtag n'existe qu'après consentement (voir App\\Support\\InlineScripts::analytics)
router.on('navigate', () => {
    if (window.AQ_GA_ID && typeof window.gtag === 'function') {
        window.gtag('event', 'page_view', {
            send_to: window.AQ_GA_ID,
            page_title: document.title,
            page_location: window.location.href,
            page_path: window.location.pathname + window.location.search,
        });
    }
});

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        const page = pages[`./Pages/${name}.vue`];
        if (page.default.layout === undefined) {
            page.default.layout = name === 'Admin/Login' ? undefined : SiteLayout;
        }
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: { color: '#de5011' },
});
