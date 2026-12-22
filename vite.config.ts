import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { resolve } from 'node:path';
import { defineConfig } from 'vite';

// Entry `app`: dashboard, editor and landing (Inertia + React 19).
// The public widget is a separate build: vite.render.config.ts (Preact, D-05).
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.tsx'],
            // CR-011: `vite build --ssr` → bootstrap/ssr/ssr.js (public pages only, see PublicPagesSsrGateway).
            ssr: 'resources/js/ssr.tsx',
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: { '@': resolve(__dirname, 'resources/js') },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
