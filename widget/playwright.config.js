import { defineConfig } from '@playwright/test'

// Ayrı bir port (5183) kullanılıyor ki geliştiricinin mock modunda açık
// tuttuğu normal `npm run dev` (5173) ile çakışmasın.
const PORT = 5183

export default defineConfig({
  testDir: './e2e',
  globalSetup: './e2e/global-setup.mjs',
  timeout: 30_000,
  fullyParallel: false,
  reporter: 'list',
  use: {
    baseURL: `http://localhost:${PORT}`,
  },
  webServer: {
    command: `npm run dev -- --port ${PORT} --strictPort`,
    url: `http://localhost:${PORT}/test-embed.html`,
    reuseExistingServer: false,
    env: {
      // Gerçek Sail backend'ine karşı test edilsin diye mock devre dışı
      // bırakılıyor (bkz. docs/archive/roadmap.md Faz 4 doğrulama notu).
      VITE_API_BASE_URL: 'http://localhost:8080',
    },
  },
})
