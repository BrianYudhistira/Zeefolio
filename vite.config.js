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
                    if (id.includes('react-dom') || id.includes('/react/') || id.includes('\\react\\')) {
                        return 'react-vendor';
                    }
                    if (id.includes('gsap') || id.includes('framer-motion')) {
                        return 'motion-vendor';
                    }
                },
            },
        },
    },
});
