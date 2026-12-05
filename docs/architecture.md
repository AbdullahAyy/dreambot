# Mimari

## Bileşenler

```
Müşteri sitesi
  └── <script src="https://cdn.<domain>/embed.js" data-bot="<public_key>">
         └── iframe: widget (React + Vite)  ──HTTP──►  /api/v1/*  (Laravel)
                                                         │
Panel (Blade + Alpine + Tailwind)  ◄────────────────────┤
Superadmin paneli                                        ├── MySQL
                                                         ├── Redis + Horizon: ProcessOfferJob (ai) → SendOfferEmailJob (mail)
                                                         ├── Claude API (teklif + soru önerisi)
                                                         ├── iyzico (abonelik ödemesi)
                                                         └── SMTP (teklif ve sistem e-postaları)
```

| Klasör | İçerik |
|---|---|
| `backend/` | Laravel 13: panel, superadmin, widget API'si, kuyruk job'ları, zamanlanmış komutlar |
| `widget/` | React + Vite: `embed.js` (host sayfaya bubble + iframe ekler) ve iframe içindeki uygulama |
| `postman/` | Widget API'si için Postman koleksiyonu |
| `docs/` | Mimari, deploy rehberi, arşivlenmiş eski roadmap'ler |

## Çok kiracılılık

- Her `User` bir `Client`'a (işletme/kiracı) bağlıdır. `superadmin` rolündeki kullanıcıların client'ı yoktur.
- Kiracıya ait modeller `BelongsToClient` trait'i ile kapsamlanır; erişim Policy'lerle
  (`BotPolicy`, `ChatSessionPolicy`, `ClientPolicy`, `PackagePolicy`) denetlenir.
- İzolasyon feature testlerle korunur (`*IsolationTest`, `PanelSessionTest` vb.).

## Veri modeli (özet)

```
Client ─┬─ User (role: user | superadmin)
        ├─ Package (hizmet/fiyat kalemleri — AI teklifinde kullanılır)
        ├─ Subscription ── Plan
        │       └─ SubscriptionPayment
        └─ Bot ─┬─ QuestionFlow (versiyonlu; yayınlanınca eski sürüm dondurulur)
                │      └─ Question (tip, seçenekler, dallanma)
                ├─ SiteVisit (widget yüklenme/açılma takibi)
                └─ ChatSession ─┬─ ChatSessionAnswer
                                ├─ ChatSessionEvent (huni olayları)
                                └─ Offer (AI çıktısı, HTML, e-posta durumu)

SiteSetting, IntegrationSetting, Translation  → global (superadmin) ayarlar
```

## Ana akışlar

### Ziyaretçi → teklif

1. `embed.js` bot'un `public_key`'i ile `GET /api/v1/bots/{public_key}` çağırır; origin
   `BotOriginGuard` ile bot'un `domain` alanına göre doğrulanır.
2. `POST /api/v1/sessions` oturum açar ve bir oturum token'ı döner. Sonraki istekler
   `ResolveBotFromSession` ile bu token üzerinden doğrulanır.
3. Her cevap `POST /sessions/{id}/answers` ile kaydedilir (dosya tipi sorular dahil).
4. `POST /sessions/{id}/complete` → bot başına günlük teklif limiti kontrol edilir →
   `ProcessOfferJob` kuyruğa alınır.
5. `ProcessOfferJob`: `OfferPromptBuilder` ile prompt kurulur, `ClaudeService` JSON şemayla
   yapılandırılmış çıktı üretir, HTML `OfferHtmlSanitizer` ile temizlenir, `Offer` kaydedilir.
6. `SendOfferEmailJob`: `OfferTemplateRenderer` ile seçili şablon (classic/modern/corporate
   veya özel HTML) render edilip ziyaretçiye gönderilir.

Widget API'si `throttle:60,1` ile sınırlıdır ve honeypot alanı içerir.

### Kayıt → onboarding → panel

`EnsureOnboardingComplete` middleware'i panel erişimini iki adıma bağlar:
1. İşletme/fatura profili (`Client::hasCompletedBillingProfile()`)
2. Ödemesi tamamlanmış abonelik (`Client::hasActiveSubscription()`, yalnızca `active`)

### Abonelik ve ödeme

- Checkout: `Panel\SubscriptionController` → iyzico 3DS → `PaymentCallbackController`
  aboneliği `active` yapar ve kart token'ını saklar.
- Yenileme: `ChargeDueSubscriptions` (günlük 03:00) dönemi biten aboneliklerden kayıtlı kartla
  tahsilat yapar. Başarısızsa abonelik `past_due` olur.
- İptal: kullanıcı iptal edince `cancel_at_period_end` işaretlenir. `ExpireCanceledSubscriptions`
  (saatlik) dönemi bitenleri `canceled` yapar. Komut çalışana kadar geçen sürede de
  `Subscription::hasLapsedAfterCancel()` aboneliği pasif sayar.
- Ödeme kayıtlarında `conversation_id` unique'tir. Callback, ödeme kaydını ve abonelik
  güncellemesini tek transaction'da yazar; tekrar gelen callback "zaten işlendi" olarak döner.
- iyzico'ya giden alıcı/adres bilgisi client'ın fatura profilinden (`billing_*` alanları) gelir.
- `Subscription` modeli, durum pasif bir değere (`past_due`, `canceled`) geçtiğinde client'ın
  tüm botlarını otomatik pasife çeker (`booted()` içindeki `updated` event'i).
- Bilinen hatalar ve yeniden yapılanma planı: `yol-haritasi.md` Faz 1.4 ve Faz 3.

### Plan özellikleri

`Plan::TOGGLEABLE_FEATURES` plan bazlı özellik bayraklarını tanımlar. Kontrol ilgili
controller'larda `Client::hasFeature()` ile yapılır. Ayarlanmamış bir bayrağın varsayılanı
şu an `true` (bkz. Faz 4).

## Entegrasyon ayarları

Google OAuth, SMTP, Claude API ve iyzico bilgileri superadmin → Entegrasyonlar ekranından
girilebilir. `IntegrationSetting` gizli alanları `encrypted` cast ile saklar;
`DynamicSettingsServiceProvider` bunları çalışma zamanında config'e yazar.

## Testler ve CI

- `php artisan test` (feature testler, MySQL). Yerel kurulum için bkz. `README.md`.
- GitHub Actions (`.github/workflows/ci.yml`): Pint, migrate, test suite; widget için lint,
  format kontrolü ve build.
