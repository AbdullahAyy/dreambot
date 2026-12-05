# Chatbot Widget

Müşteri sitelerine gömülen sohbet widget'ı. React uygulaması bir `iframe` içinde
çalışır; müşteri sitesine eklenen `embed.js` bu iframe'i oluşturur ve yönetir.

## Geliştirme

```bash
npm install
npm run dev
```

Backend (Faz 4) henüz yoksa `.env`'de `VITE_API_BASE_URL` boş bırakılmalı — bu durumda
istekler dev server'ın kendisine gider ve `dev-api-mock.js` (sadece `npm run dev`'de aktif)
sahte yanıtlar döner. Gerçek backend hazır olunca:

```
VITE_API_BASE_URL=http://localhost:8080
```

### Uçtan uca embed testi

`http://localhost:5173/test-embed.html` — gerçek bir müşteri sitesi gibi `embed.js`'i
içeren örnek bir sayfa. Sağ altta beliren bubble'a tıklayıp tam soru akışını (mock veya
gerçek backend ile) tarayıcıda görsel olarak test etmek için kullanılır.

> Not: `public/embed.js`, `dist/v1/embed.js`'ten kopyalanan geçici bir dosyadır (gitignore'da).
> `embed.js`'i değiştirdikten sonra test sayfasına yansıması için `npm run build:embed &&
cp dist/v1/embed.js public/embed.js` çalıştırılmalı.

## Build

```bash
npm run build          # app + embed.js, ikisi de widget/dist/v1/ altına
npm run build:app      # sadece React app (dist/v1/index.html, tek dosya)
npm run build:embed    # sadece embed.js (IIFE, dist/v1/embed.js)
```

`dist/v1/` klasörü olduğu gibi bir CDN/statik hosting'e taşınabilir — versiyon numarası
(`v1`) ileride kırıcı değişikliklerde artırılmalı (örn. `v2`), böylece eski embed
kodunu kullanan müşteri siteleri etkilenmez.

## Mimari

- `src/embed/embed.js` — müşteri sitesine eklenen loader script (IIFE, `document.currentScript`
  kullanır — bu yüzden ES module olarak build edilemez)
- `src/App.jsx` + `src/hooks/useWidgetSession.js` — widget'ın kendisi (iframe içinde çalışır)
- `src/api.js` — backend API sözleşmesi (bkz. `docs/archive/roadmap.md` — Faz 3 notu)
- `src/parentBridge.js` — iframe → parent `postMessage` protokolü
