import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.jsx', 'resources/css/app.css'],
            refresh: true,
        }),
        react(),
    ],
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (!id.includes('node_modules')) {
                        return;
                    }
                    if (id.includes('@headlessui') || id.includes('@floating-ui')) {
                        return 'headlessui-vendor';
                    }
                    if (id.includes('gsap')) {
                        return 'motion-vendor';
                    }
                    if (
                        id.includes('node_modules/react/') ||
                        id.includes('node_modules\\react\\') ||
                        id.includes('node_modules/react-dom/') ||
                        id.includes('node_modules\\react-dom\\') ||
                        id.includes('node_modules/scheduler/') ||
                        id.includes('node_modules\\scheduler\\')
                    ) {
                        return 'react-vendor';
                    }
                },
            },
        },
    },
});
