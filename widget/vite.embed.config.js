import { fileURLToPath } from 'node:url'
import { defineConfig } from 'vite'

// embed.js için ayrı build hedefi: IIFE formatında, tek dosya, hash'siz sabit
// isim (müşteri sitelerindeki <script src="..."> etiketi sabit bir URL bekler).
// document.currentScript'in çalışabilmesi için IIFE şart (ES module script'lerde
// document.currentScript daima null döner).
// Ana app build'i (vite.config.js) ile aynı dist/v1 klasörüne, onu silmeden ekler
// (emptyOutDir:false) — build sırası: `vite build && vite build --config vite.embed.config.js`.
export default defineConfig({
  build: {
    outDir: 'dist/v1',
    emptyOutDir: false,
    lib: {
      entry: fileURLToPath(new URL('./src/embed/embed.js', import.meta.url)),
      name: 'ChatbotWidgetEmbed',
      formats: ['iife'],
      fileName: () => 'embed.js',
    },
  },
})
