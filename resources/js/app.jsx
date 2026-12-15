import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { AdminThemeProvider } from './Contexts/AdminThemeContext';

const appName = import.meta.env.VITE_APP_NAME || 'ZeeFolio';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(
            <AdminThemeProvider>
                <App {...props} />
            </AdminThemeProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});
