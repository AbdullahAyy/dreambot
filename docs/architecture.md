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
    past_due --> canceled: 3 tekrar deneme başarısız (markPastDue)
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
| `past_due` | Kapalı | Dunning: tekrar deneme gün 1, 3, 7; kart güncelleme ekranından hemen ödenebilir |
| `canceled` | Kapalı | |
| `expired` | Kapalı | Deneme ödeme olmadan bitti; deneme tekrar başlamaz |

Süre koşulları okuma anında da uygulanır: deneme ya da planlanmış iptal biter bitmez,
zamanlanmış komut durumu henüz değiştirmemiş olsa bile panel kapanır.

Botlar: kapalı bir duruma geçişte aktif botlar `is_active=false` ve `paused_at` ile
duraklatılır. Açık bir duruma dönüşte yalnızca `paused_at` dolu ve `banned_at` boş botlar
açılır. Superadmin'in banladığı botlar kapalı kalır. Kullanıcı bir botu elle açar ya da
kapatırsa `paused_at` temizlenir; kapattığı bot ödeme gelince kendiliğinden açılmaz.

Zamanlanmış komutlar:
- `subscriptions:charge-due` (günlük 03:00): dönemi bitmiş `active` abonelikleri ve tekrar
  deneme günü gelmiş (`next_retry_at`) `past_due` abonelikleri kayıtlı kartla yeniler.
- `subscriptions:expire-canceled` (saatlik): dönemi biten `cancel_scheduled` → `canceled`.
- `subscriptions:process-trials` (saatlik): bitişe 3 gün ve 1 gün kala `TrialEndingMail`
  (her biri bir kez, `trial_reminder_*_sent_at`), süresi dolan deneme → `expired`.

### Abonelik ve ödeme

- iyzico erişimi `App\Services\Iyzico\IyzicoGateway` arayüzü üzerinden; gerçek uygulaması
  `IyzicoClient`, testlerde `Tests\Fakes\FakeIyzicoGateway`.
- Checkout Form (3DS): `CheckoutService::start` bir `payment_checkouts` kaydı açar
  (amaç, plan, dönem, tutar, conversationId, token). Amaçlar: `subscribe` (yeni/yeniden
  abonelik), `card_update` (1 TL doğrulama, hemen iptal edilir), `recovery` (past_due'da
  gecikmiş yenilemenin yeni kartla ödenmesi).
- Sonuç iki yoldan gelir ve ikisi de `CheckoutService::complete`'e düşer:
  - Callback (`payment/iyzico/callback`, tarayıcı). Kullanıcı 3DS sonrası pencereyi kapatırsa hiç gelmez.
  - Webhook (`payment/iyzico/webhook`, iyzico sunucusu). İmza: `X-IYZ-SIGNATURE-V3` =
    hex(HMAC-SHA256(secretKey + iyziEventType + iyziPaymentId + token + paymentConversationId + status, secretKey)).
    Geçersiz imza 401.
- İdempotency: checkout satırı transaction içinde `lockForUpdate` ile kilitlenir, `pending`
  değilse dokunulmaz; `subscription_payments.conversation_id` ve `iyzico_payment_id` unique.
  Ödeme sonucu her zaman iyzico'dan token ile çekilir; webhook gövdesi sonuç olarak kullanılmaz.
- iyzico parayı çekip kayıt transaction'ı beklenmedik bir hatayla geri alınırsa `Log::critical`
  (`iyzico_payment_id`, `conversation_id`, token) yazılır; checkout `pending` kalır, iyzico'nun
  webhook tekrarı yeniden işler.
- iyzico'ya giden alıcı/adres bilgisi client'ın fatura profilinden (`billing_*` alanları) gelir.
- Bilinen hatalar ve yeniden yapılanma planı: `yol-haritasi.md` Faz 1.4 ve Faz 3.

### Fiyat kilidi ve plan değişikliği

Hesaplar `App\Services\Billing\Pricing` içindedir (yalnızca hesaplar, yazmaz).

**Fiyat kilidi (B6).** Abone olunan fiyat `subscriptions.price`'ta saklanır; yenilemeler bu
fiyattan yapılır, planın güncel fiyatından değil. Plan fiyatı değişince (`Plan` modelinin
`updated` olayı → `PriceChangeNotifier`) o plan ve dönemdeki her aboneye:
- `next_price` ve `next_price_applies_from` yazılır, `PriceChangeMail` gönderilir.
- Artışta `next_price_applies_from` = bildirim + 30 gün; yeni fiyat bu tarihte veya sonrasında
  başlayan ilk yenilemede uygulanır. Örnek: yenilemeye 10 gün varken bildirilen artış bir
  sonraki aylık yenilemede (~40. gün) uygulanır.
- İndirimde sıradaki yenilemede uygulanır.

**Plan değişikliği (B5).** Yön: yeni planın aylık liste fiyatı yüksekse upgrade, düşükse
downgrade. Aynı fiyat seviyesinde aylık → yıllık upgrade, yıllık → aylık downgrade.

Upgrade hemen uygulanır:

```
dönem süresi    = dönem bitişi − (dönem bitişi − 1 fatura aralığı)   // 1 ay ya da 12 ay
kalan değer     = ödenen fiyat × min(kalan süre, dönem süresi) / dönem süresi   // saniye bazında, 2 hane
kullanılabilir  = kalan değer + kredi bakiyesi
bugün çekilecek = max(0, yeni plan fiyatı − kullanılabilir)
yeni kredi      = max(0, kullanılabilir − yeni plan fiyatı)
yeni dönem      = bugün → bugün + yeni fatura aralığı; fiyat = yeni planın güncel fiyatı (kilitlenir)
```

Örnek: 1 Aralık'ta başlamış 900 TL aylık plan (31 günlük dönem), 11 Aralık'ta 1.800 TL'lik
plana: kalan değer 900 × 21/31 = 609,68 TL, bugün çekilen 1.190,32 TL.

Dönem süresi bitişten geriye bir fatura aralığı alınır; böylece deneme günleri üzerine
eklenmiş ilk dönemde deneme günleri ücretli sayılmaz. Fark saklı kartla 3DS'siz çekilir
(`PlanChanger`). Tahsilat başarısızsa abonelik değişmez ve past_due'ya düşmez. Kredi yeni
fiyatı aşarsa (ör. yıllıktan aylık üst plana) artan kısım `credit_balance`'a yazılır ve
sonraki yenilemelerden düşülür.

Downgrade dönem sonunda uygulanır: `pending_plan_id` ve `pending_billing_period` yazılır;
yenilemede yeni planın güncel fiyatı tahsil edilir ve kilitlenir. Dönem bitmeden geri alınabilir.

### Dunning (B7)

`ChargeDueSubscriptions` yenileme reddinde aboneliği `past_due` yapar (botlar duraklar) ve
`PaymentFailedMail` gönderir (kart güncelleme linkiyle). Tekrar denemeler ilk başarısızlık
gününden 1, 3 ve 7 gün sonra yapılır (`next_retry_at`, `dunning_attempts`). Her başarısızlıkta
yine e-posta gider; üçüncü tekrar deneme de başarısızsa abonelik `canceled` olur. Başarılı
deneme ya da kart güncelleme ekranından ödeme aboneliği `active` yapar ve botları açar. Hizmet
duraklatıldığı için yeni dönem ödeme anında başlar.

Çift tahsilat koruması: aynı dönem bitişi için başarılı bir `renewal` kaydı varsa iyzico'ya
gidilmez. Ödeme kaydı abonelik güncellemesinden önce ve ayrı yazılır.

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
