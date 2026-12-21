import { createApp, h, type DefineComponent } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import '../css/app.css';

type LayoutComponent = DefineComponent & { layout?: unknown };

void createInertiaApp({
    title: (title) => (title ? `${title} — GUILD//OPS` : 'GUILD//OPS'),
    resolve: async (name) => {
        const pages = import.meta.glob<{ default: LayoutComponent }>('./pages/**/*.vue');
        const loader = pages[`./pages/${name}.vue`];

        if (!loader) {
            throw new Error(`Unknown page: ${name}`);
        }

        const page = await loader();
        page.default.layout = page.default.layout ?? (name.startsWith('auth/') ? AuthLayout : AdminLayout);

        return page.default;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#C6F36B',
        showSpinner: false,
    },
});
