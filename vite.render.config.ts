import preact from '@preact/preset-vite';
import laravel from 'laravel-vite-plugin';
import { resolve } from 'node:path';
import { defineConfig } from 'vite';

// Entry `render`: public widget for OBS (feature 005). Separate build so that
// `react` → `preact/compat` applies ONLY here (D-05). Budget: ≤ 20 KB gz, limit 60 KB gz (C-PERF-1).
// Output: public/build-render · hot file: public/render.hot (see resources/views/render/show.blade.php).
export default defineConfig({
    // Own dep-optimizer cache: `npm run dev` runs this server next to the app one, and a shared
    // node_modules/.vite made each re-optimization delete the other server's chunks.
    cacheDir: 'node_modules/.vite-render',
    plugins: [
        laravel({
            input: ['resources/js/render/main.tsx'],
            buildDirectory: 'build-render',
            hotFile: 'public/render.hot',
            refresh: false,
        }),
        preact(),
    ],
    resolve: {
        alias: { '@': resolve(__dirname, 'resources/js') },
    },
    server: {
        port: 5174,
        strictPort: true,
    },
});
