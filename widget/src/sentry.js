/**
 * Faz 2.7: widget (iframe içi uygulama) hata takibi.
 *
 * Yalnızca build sırasında VITE_SENTRY_DSN verilmişse yüklenir (bkz.
 * main.jsx); verilmemişse Vite bu modülü ve @sentry/browser'ı pakete hiç
 * koymaz. embed.js (müşteri sitesinde çalışan yükleyici) bilerek kapsam
 * dışında: başkasının sayfasındaki hataları toplamamak için.
 *
 * Kiracı bağlamı: herkese açık bot anahtarı etiketlenir. client_id / bot_id
 * public API'de bilerek yok; aynı isteklerin backend olayları bu iki
 * etiketi taşır (bkz. backend App\Support\TenantContext).
 */
import * as Sentry from '@sentry/browser'

export function initSentry({ dsn, botPublicKey }) {
  Sentry.init({
    dsn,
    environment: import.meta.env.VITE_SENTRY_ENVIRONMENT || import.meta.env.MODE,
    release: import.meta.env.VITE_SENTRY_RELEASE || undefined,
    sendDefaultPii: false,
    // Ziyaretçi cevapları kişisel veri içerebilir: konsol kayıtlarını ve
    // istek gövdelerini breadcrumb olarak göndermiyoruz.
    integrations: (defaults) =>
      defaults.filter((integration) => integration.name !== 'Breadcrumbs'),
    tracesSampleRate: 0,
  })

  if (botPublicKey) {
    Sentry.setTag('bot_public_key', botPublicKey)
  }
}
