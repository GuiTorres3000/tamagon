import { defineConfig } from 'vite';
// Build só da página de renderização (dev). Saída fora do projeto.
export default defineConfig({ base: './', build: { outDir: '/tmp/render-build', emptyOutDir: true, rollupOptions: { input: 'render.html' } } });
