import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { viteSingleFile } from 'vite-plugin-singlefile'
import { devApiMockPlugin } from './dev-api-mock.js'

// Widget bir iframe içinde çalışacağı için build çıktısı tek bir
// self-contained HTML dosyasına (JS+CSS inline) sıkıştırılıyor.
// embed.js ayrı bir build hedefi (vite.embed.config.js) — bkz. Görev 3.4.
// Her ikisi de dist/v1 altına, versiyonlanmış CDN/statik dosya yolu
// stratejisiyle (örn. /widget/v1/embed.js) çıkar.
// https://vite.dev/config/
export default defineConfig({
  plugins: [react(), tailwindcss(), viteSingleFile(), devApiMockPlugin()],
  build: {
    outDir: 'dist/v1',
    cssCodeSplit: false,
    assetsInlineLimit: 100000000,
  },
})
