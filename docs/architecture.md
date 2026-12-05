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

Kayıt (e-posta veya Google) client'ı açarken kartsız 14 günlük denemeyi de başlatır
(`SubscriptionLifecycle::startTrial`, K6). `EnsureOnboardingComplete` panel erişimini iki
koşula bağlar:
1. İşletme/fatura profili (`Client::hasCompletedBillingProfile()`). Profil kaydedilince
   kullanıcı doğrudan panele gider.
2. Hizmeti süren bir abonelik (`Client::hasActiveSubscription()` → `Subscription::isActive()`):
   süresi dolmamış deneme, `active`, ya da dönemi bitmemiş `cancel_scheduled`. Değilse
   plan seçimine (`panel.subscription.checkout`) yönlendirilir.

Deneme özelliğinden önce açılmış ve hiç aboneliği olmayan hesaplar ilk panel ziyaretinde
bir kez deneme alır.

### Abonelik durum makinesi

Tüm durum geçişleri `App\Services\Billing\SubscriptionLifecycle` içindedir. Controller,
komut ve callback'ler `status` yazmaz; model, servis dışından gelen durum değişikliğini
`LogicException` ile reddeder (`status` mass-assignable da değildir). İzin verilmeyen geçiş
`InvalidSubscriptionTransition` fırlatır.

```mermaid
stateDiagram-v2
    [*] --> trialing: kayıt (startTrial)
    trialing --> active: ilk ödeme (activate)
    trialing --> expired: deneme bitti (expireTrial)
    expired --> active: ödeme (activate)
    active --> active: yenileme (renew)
    active --> past_due: yenileme reddedildi (markPastDue)
    past_due --> active: yenileme / ödeme (renew, activate)
    past_due --> canceled: dunning bitti (Faz 3b)
    active --> cancel_scheduled: kullanıcı iptal etti (scheduleCancellation)
    cancel_scheduled --> active: iptal geri alındı (resume)
    cancel_scheduled --> canceled: dönem bitti (endCanceled)
    canceled --> active: yeniden abonelik (activate)
```

| Durum | Panel ve botlar | Not |
|---|---|---|
| `trialing` | Açık, `trial_ends_at` geçene kadar | Kart yok. Bitmeden ödeyenin kalan günleri yanmaz, dönem deneme bitişinden sayılır |
| `active` | Açık | |
| `cancel_scheduled` | Açık, `current_period_ends_at` geçene kadar | Yenilenmez. Dönem bitmeden geri alınabilir, isteğe bağlı neden saklanır |
| `past_due` | Kapalı | Faz 3b'de dunning (gün 1, 3, 7) bu duruma bağlanacak |
| `canceled` | Kapalı | |
| `expired` | Kapalı | Deneme ödeme olmadan bitti; deneme tekrar başlamaz |

Süre koşulları okuma anında da uygulanır: deneme ya da planlanmış iptal biter bitmez,
zamanlanmış komut durumu henüz değiştirmemiş olsa bile panel kapanır.

Botlar: kapalı bir duruma geçişte aktif botlar `is_active=false` ve `paused_at` ile
duraklatılır. Açık bir duruma dönüşte yalnızca `paused_at` dolu ve `banned_at` boş botlar
açılır. Superadmin'in banladığı botlar kapalı kalır. Kullanıcı bir botu elle açar ya da
kapatırsa `paused_at` temizlenir; kapattığı bot ödeme gelince kendiliğinden açılmaz.

Zamanlanmış komutlar:
- `subscriptions:charge-due` (günlük 03:00): `active`/`past_due` ve dönemi bitmiş abonelikleri
  kayıtlı kartla yeniler.
- `subscriptions:expire-canceled` (saatlik): dönemi biten `cancel_scheduled` → `canceled`.
- `subscriptions:process-trials` (saatlik): bitişe 3 gün ve 1 gün kala `TrialEndingMail`
  (her biri bir kez, `trial_reminder_*_sent_at`), süresi dolan deneme → `expired`.

### Abonelik ve ödeme

- iyzico erişimi `App\Services\Iyzico\IyzicoGateway` arayüzü üzerinden; gerçek uygulaması
  `IyzicoClient`, testlerde `Tests\Fakes\FakeIyzicoGateway`.
- Checkout: `Panel\SubscriptionController` → iyzico 3DS → `PaymentCallbackController`
  ödeme kaydını yazar ve `SubscriptionLifecycle::activate` ile aboneliği `active` yapar, kart
  token'ını saklar.
- Ödeme kayıtlarında `conversation_id` unique'tir. Callback, ödeme kaydını ve abonelik
  güncellemesini tek transaction'da yazar; tekrar gelen callback "zaten işlendi" olarak döner.
- iyzico'ya giden alıcı/adres bilgisi client'ın fatura profilinden (`billing_*` alanları) gelir.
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
