import { defineConfig } from 'vite';
export default defineConfig({ base: './', build: { outDir: '/tmp/render-build', emptyOutDir: true, rollupOptions: { input: 'render.html' } } });
