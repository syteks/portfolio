import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import * as path from 'path';

// Private album app: built outside public/ and served by Laravel only after login.
export default defineConfig({
    base: './',
    publicDir: false,
    plugins: [vue()],
    resolve: {
        alias: { '@album': path.resolve(import.meta.dirname, 'resources/album/src') },
    },
    build: {
        outDir: 'resources/album/dist',
        emptyOutDir: true,
        manifest: true,
        rollupOptions: { input: 'resources/album/src/main.js' },
    },
});
