import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// O build vai para ../app. O index.php lê o manifest para incluir o JS e o CSS certos.
export default defineConfig({
  plugins: [react()],
  base: './',
  build: { outDir: '../app', emptyOutDir: true, manifest: true },
});
