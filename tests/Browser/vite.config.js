import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

const path = (relative) => fileURLToPath(new URL(relative, import.meta.url));

export default defineConfig({
    base: './',
    build: {
        outDir: path('./dist'),
        emptyOutDir: true,
        rollupOptions: {
            input: { app: path('./app.js'), legacy: path('./legacy.js') },
            output: { entryFileNames: '[name].js', chunkFileNames: '[name].js', assetFileNames: '[name][extname]' },
        },
    },
});
