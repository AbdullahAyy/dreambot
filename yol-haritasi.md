# Dreambot — Ürünleşme Yol Haritası (v3)

> **Bu dosya Claude Code için yazıldı.** Fazlar sırayla uygulanmalı; her faz kendi branch'inde geliştirilip PR ile birleştirilmeli. Tamamlanan maddeler `[x]` ile işaretlenmeli, alınan kararlar ilgili maddenin altına kısa bir not olarak eklenmeli.
>
> Hazırlanma tarihi: 2026-12-04 · Önceki roadmap'ler: `roadmap.md` (v1), `chatbot-saas-revizyon-roadmap.md` (v2)

---

## Mevcut Durum Özeti

**Ürün:** İşletmelerin sitesine gömülen anket/chatbot widget'ı. Ziyaretçinin cevaplarına göre Claude ile kişiselleştirilmiş teklif üretip e-postayla gönderir. Çok kiracılı SaaS, abonelikle satılır.

**Stack:** Laravel 13 (PHP 8.3+), Blade + Alpine panel, React + Vite widget (iframe embed), MySQL, `database` queue/cache/session, iyzico, Claude API, tek VDS üzerinde Nginx + Supervisor.

**Sağlam olanlar (korunacak):**
- Kiracı izolasyonu (`BelongsToClient`, Policy'ler) ve izolasyon testleri
- Widget API güvenliği: oturum token'ı, origin kontrolü, honeypot, bot başına günlük AI limiti
- Claude çıktısının JSON şemayla zorlanması, HTML sanitize
- 28 feature test dosyası (~150 test metodu) + GitHub Actions CI

**Ana sorunlar:**
1. Tasarım (landing + panel) basit ve amatör görünüyor.
2. AI eğitimi zahmetli ve yüzeysel: işletme bilgisi birkaç serbest metin alanı ve elle girilen paketlerden ibaret.
3. Ödeme/abonelik akışında gerçek mantık hataları var (bkz. Faz 3).
4. Altyapı tek sunucu: offsite yedek, staging, izleme ve hata takibi yok.
5. Hukuki/uyumluluk eksikleri: KVKK, sözleşmeler, e-fatura.

---

## Claude Code Çalışma Kuralları (her fazda geçerli)

- [ ] **Production sunucusunda asla** `migrate:fresh`, `migrate:reset`, `db:wipe`, `--env=X` bayraklı artisan komutu çalıştırma. (Geçmişte prod DB bu yüzden silindi.)
- [ ] Prod'a elle dosya düzenleme yok. Her değişiklik staging'de doğrulandıktan sonra CI üzerinden deploy edilir (Faz 2 sonrası).
- [ ] Her yeni iş mantığı feature test ile gelir; ödeme ile ilgili her değişiklik için senaryo testi zorunlu.
- [ ] Testler yalnızca `php artisan test` ile çalıştırılır (phpunit.xml env override'ı).
- [ ] Gizli bilgi (şifre, API key, IP, kişisel e-posta) hiçbir `.md` dosyasına veya commit'e yazılmaz.
- [ ] Her faz sonunda bu dosya güncellenir; oturum notları ayrı dosya olarak değil, ilgili fazın altına kısa not olarak eklenir.

---

## Faz 0 — Karar Noktaları (kod yok, önce netleşmeli)

Aşağıdaki kararlar sonraki fazların kapsamını belirler. Varsayılan tercihler yazıldı; ürün sahibi aksini söylemezse bunlarla ilerlenir.

| # | Karar | Varsayılan | Etkilediği faz |
|---|---|---|---|
| K1 | Ürün adı ve domain | Tek isim seçilecek ("Dreambot" / "NV Agent" / "AI Chatbot Teklif Sistemi" karmaşası bitecek); ürün kendi domainine taşınacak | 1, 6 |
| K2 | Hedef pazar | Önce Türkiye (TL, iyzico); yurt dışı sonra | 3, 7 |
| K3 | Ödeme altyapısı | iyzico **Abonelik API**'sine geçiş (elle yazılmış yenileme mantığı yerine) | 3 |
| K4 | Panel teknolojisi | **Seçenek A:** Blade + Alpine'de kalıp baştan tasarım (daha hızlı). **Seçenek B:** Inertia + React (widget ile aynı dil, daha modern, daha büyük iş). Varsayılan: A | 6 |
| K5 | Hosting | Laravel Forge (veya Ploi) + Hetzner/DigitalOcean; alternatif: Laravel Cloud | 2 |
| K6 | Deneme süresi | 14 gün, kart istenmeden | 3, 4 |
| K7 | Site tarama yöntemi | Harici servis (Firecrawl / Jina Reader vb.) ile başla, gerekirse kendi crawler | 5 |

> Not (2026-12-04, Faz 1): Faz 1'de varsayılanlarla ilerlendi. K1 hâlâ açık. Ürün adı kod tarafında tek yere bağlandı (`PRODUCT_NAME`), karar verilince yalnızca config değişecek. Diğer kararlar Faz 1'i etkilemedi.

---

## Faz 1 — Temizlik ve Kritik Düzeltmeler

**Amaç:** Repo ve kod tabanını ürün haline getirmeye hazır, güvenli bir başlangıç noktasına çekmek.

### 1.1 Repo hijyeni
- [ ] Repo **private** yapılacak (şu an public).
  > Not: Ürün sahibi yapacak.
- [x] `HANDOFF.md`, `OTURUM_NOTU_2026-07-11.md` repodan kaldırılacak. İçlerindeki kalıcı bilgiler (deploy gotcha'ları vb.) `docs/` altına, gizli bilgilerden arındırılarak taşınacak.
  > Not: Kalıcı bilgiler (prod DB silinme olayının dersi, cache serialize hatası, CSP/OPcache/nginx gotcha'ları, açık konular) `docs/deployment.md`'ye taşındı. IP, SSH kullanıcısı, domain, e-posta ve şifreler taşınmadı.
- [x] Dokümantasyon tek yapıya toplanacak:
  - `README.md` → proje özeti + yerel kurulum
  - `docs/architecture.md` → mimari, veri modeli, akışlar
  - `docs/deployment.md` → mevcut `DEPLOYMENT.md`'nin sadeleşmiş hali (IP, kullanıcı adı vb. olmadan)
  - `yol-haritasi.md` → bu dosya; eski roadmap'ler `docs/archive/` altına
  > Not: Koddaki `roadmap.md` / `DEPLOYMENT.md` yorum atıfları yeni yollara güncellendi.
- [ ] Superadmin ve test hesaplarının şifreleri değiştirilecek, superadmin için 2FA zorunlu hale getirilecek.
  > Not: 2FA zorunluluğu yapıldı (`EnsureSuperadminHasTwoFactor`): 2FA'sı kapalı superadmin yönetim ekranlarına giremez, profil sayfasındaki 2FA kurulumuna yönlendirilir. Mevcut superadmin'ler bir sonraki girişte 2FA kurmak zorunda. **Şifre değişikliği ürün sahibinde.**
- [ ] Not: Dosyaları silmek yetmez, içerik git geçmişinde kalır. Ürün henüz yayında olmadığı ve gerçek müşteri verisi bulunmadığı için repo'yu private yapmak + ifşa olan tüm şifre/anahtarları değiştirmek yeterli. Yine de repo ileride tekrar public yapılacaksa geçmiş `git filter-repo` ile temizlenmeli.

### 1.2 İsimlendirme tutarlılığı (K1'e bağlı)
- [x] `APP_NAME`, iyzico sepet ürün adı (`IyzicoClient::basketItemFor`), e-posta şablonları, landing, `package.json` adları tek ürün adına çekilecek.
  > Not: Ad henüz kesinleşmediği için tek kaynak `config/product.php` (`PRODUCT_NAME`); `APP_NAME="${PRODUCT_NAME}"`. Varsayılan "NV Agent" (bugün görünen ad), yani görünür bir değişiklik yok. Widget'ın "Powered by" satırı API'deki `product_name` alanından okunuyor. E-posta şablonlarında sabit ad yoktu (`config('app.name')` kullanıyorlardı). Teknik paket adları (`package.json`, Postman) repo adı `dreambot` oldu.
- [x] `billing@nvagent.app` gibi sabit e-posta adresleri config'e taşınacak.
  > Not: `PRODUCT_SUPPORT_EMAIL` (landing iletişim) ve `PRODUCT_BILLING_EMAIL` (iyzico yedek alıcı e-postası).

### 1.3 Yerel geliştirme ortamı
- [ ] Sail (Docker) ile tek komutta ayağa kalkan yerel ortam doğrulanacak ve README'ye yazılacak (MySQL, Redis, Mailpit dahil).
  > Not: **Engel (2026-12-04 itibarıyla sürüyor):** Docker Desktop'ın kurulduğu bildirildi ama makinede `docker` komutu, Docker Desktop kurulumu ya da WSL dağıtımı bulunamadı; Sail yine çalıştırılamadı ve doğrulanmadı. `compose.yaml`'a Redis servisi eklendi, README'deki portlar `.env.example` ile hizalandı. Docker'sız alternatif (PHP 8.3 + MySQL/MariaDB) README'ye yazıldı ve bu yolla doğrulandı: migrate, seed ve 171 test geçiyor. Migration'lar MySQL'e özgü SQL içerdiği için SQLite desteklenmiyor.
  > Test suite main'de 150 testin 46'sında kırıktı (zorunlu onboarding sonrası güncellenmemiş testler, e-posta sorusu zorunluluğu, Vite manifest bağımlılığı). Onarıldı. Ayrıca main'de 9 dosyada Pint ihlali vardı, düzeltildi.
- [x] `DemoSeeder` ile anlamlı demo verisi: 1 superadmin, 2 müşteri, botlar, akışlar, örnek oturumlar ve teklifler.
  > Not: Müşteriler onboarding'i tamamlamış ve aktif abonelikli. Planlar, paketler, 30 güne yayılmış ziyaretler, tamamlanan/yarım/açık oturumlar ve sent/queued/failed teklifler var. Tüm şifreler `password`. Production'da çalışmayı reddeder. `DemoSeederTest` panelin bu veriyle açıldığını doğruluyor.

### 1.4 Hızlı ödeme düzeltmeleri (Faz 3'ü beklemeden)
Küçük ama doğrudan para kaybettiren hatalar; altyapı fazı beklenmeden burada kapatılacak. Faz 3'teki büyük yeniden yapılanma bu düzeltmeleri bozmadan üzerine kurulacak.
- [x] **B1:** İptal edilen abonelik dönem sonunda `canceled` durumuna geçsin, botlar otomatik pasife çekilsin (zamanlanmış komut, günlük). Feature test: iptal → dönem sonu → `canceled` + botlar pasif + panel plan seçimine yönlendirir.
  > Not: `subscriptions:expire-canceled` günlük yerine **saatlik** çalışıyor. Ayrıca `Subscription::hasLapsedAfterCancel()` (Faz 3a'da `Subscription::isActive()` içine alındı) sayesinde komut çalışana kadar geçen sürede de abonelik pasif sayılıyor. Testler: `tests/Feature/Billing/SubscriptionCancellationTest.php`.
- [x] **B2:** iyzico'ya giden alıcı ve adres bilgileri client'ın gerçek fatura profilinden (ad, vergi/TC no, adres, şehir, ilçe, posta kodu, telefon) gelsin. Profilde telefon yoksa onboarding'e zorunlu alan olarak eklensin. Sabit `billing@nvagent.app` config'e taşınsın.
  > Not: Veritabanında telefon alanı hiç yoktu, `clients.billing_phone` eklendi. Profil/onboarding formunda zorunlu ve `+90…` biçimine normalize ediliyor. **Karar:** Telefon `hasCompletedBillingProfile()` kontrolüne eklenmedi. Böylece mevcut aktif müşteriler panelden kilitlenmiyor, telefon bir sonraki profil kaydında isteniyor. Telefonu olmayan eski kayıtlarda iyzico'ya `gsmNumber` hiç gönderilmiyor (opsiyonel alan). Ad/soyad bireyselde resmi addan, kurumsalda hesap sahibinin adından alınıyor. Kimlik no alanına bireyselde TCKN, kurumsalda VKN gidiyor (iyzico canlı hesabıyla doğrulanmalı, bkz. Faz 3.5). Testler: `IyzicoBuyerDetailsTest`, `ClientProfileTest`.
- [x] **B8:** `subscription_payments.conversation_id` için unique index (mevcut veride çakışma olmadığı önce kontrol edilecek).
  > Not: Prod verisine erişilmedi. Kontrolü migration'ın kendisi yapıyor: çakışma varsa index eklemeden ve veriye dokunmadan durup çakışan kayıtları listeliyor. Callback artık ödeme kaydını abonelik güncellemesinden önce, aynı transaction'da yazıyor; eşzamanlı ikinci callback unique index'e takılıp "zaten işlendi" dönüyor. Testler: `PaymentIdempotencyTest`.

---

## Faz 2 — Altyapı ve DevOps

**Amaç:** Uygulamanın canlıda sağlıklı, yedekli, izlenebilir çalışması.

### 2.1 Hedef mimari

```
Cloudflare (DNS, SSL, WAF, CDN)
   ├── app.<domain>      → Laravel (Nginx + PHP-FPM)  ─┐
   ├── cdn.<domain>      → Widget statik dosyaları      │
   └── <domain>          → Landing                      │
                                                        ├── MySQL (ayrı/managed)
   Queue: Redis + Horizon (ayrı worker süreçleri)       ├── Redis (queue, cache, session)
   Dosyalar: Cloudflare R2 (S3 uyumlu)                  └── R2 (uploads + yedekler)
   E-posta: Resend / Postmark / SES
   İzleme: Sentry + Better Stack/UptimeRobot
```

### 2.2 Ortamlar
- [ ] **Staging** ortamı kurulacak (prod ile aynı yapı, ayrı DB, iyzico sandbox, ayrı Claude API key).
- [ ] **Production** ortamı Forge/Ploi ile yönetilecek (K5).
- [ ] Mevcut VDS'teki veriler (varsa) yeni ortama taşınacak; eski sunucu kapatılacak.

### 2.3 Kuyruk, cache, session
- [x] `QUEUE_CONNECTION`, `CACHE_STORE`, `SESSION_DRIVER` → Redis.
  > Not: `.env.example` varsayılanı Redis; env ile `database`'e geri alınabilir. Redis/Horizon/cache önekleri ve session cookie adı ürün adından ayrıldı (ad değişince oturumlar düşmesin).
- [x] Laravel Horizon kurulacak; kuyruklar ayrılacak: `ai` (Claude çağrıları), `mail`, `default`. AI kuyruğuna ayrı worker ve timeout.
  > Not: Zaman aşımları sıralı: Claude HTTP 120 sn < job 170 sn < worker 180 sn < `retry_after` 240 sn.
- [x] Horizon paneli sadece superadmin'e açık olacak.
  > Not: Yerel ortam dahil; `auth` + `superadmin.2fa` arkasında.
- [x] `SiteSetting::current()` ve `FunnelReportService` cache sorunları (model serialize) Redis'te tekrar doğrulanacak.
  > Not: Gerçek Redis'e karşı test yazıldı (`RedisCacheTest`). Docker olmadığı için yerelde atlanıyor; CI'da Redis servisiyle zorunlu çalışıyor (`REQUIRE_SERVICES=1`).

### 2.4 Dosya depolama
- [x] Ziyaretçi dosya yüklemeleri, avatarlar, maskotlar, logo/favicon → R2 (private bucket + imzalı URL ile indirme).
  > Not: Kod hazır, R2 hesabı bekleniyor. `UPLOADS_DISK` (özel, süreli imzalı URL) ve `MEDIA_DISK` (public bucket; maskot müşteri sitelerinde gösterildiği için imzasız). Sail'e isteğe bağlı MinIO eklendi; açık kaynak MinIO arşivlendiği için yalnızca yerel kullanım içindir.
- [ ] Mevcut `storage/app` dosyaları taşınacak.
  > Not: `php artisan files:migrate-to-cloud` komutu yazıldı ve test edildi ama **çalıştırılmadı**. Adımlar `docs/deployment.md` → 6b'de.

### 2.5 Yedekleme
- [x] `spatie/laravel-backup` ile günlük DB + dosya yedeği → R2 (sunucu dışı), 30 gün saklama.
  > Not: Kod hazır. Hedef `BACKUP_DISKS` ile (`s3-backups` → ayrı R2 bucket'ı); arşivler şifreli. Sunucuda zamanlama `BACKUP_SCHEDULE_ENABLED=true` ile açılacak. `.env` (APP_KEY) yedeklenmiyor, ayrıca saklanmalı.
- [x] Yedek başarısız olursa e-posta/Slack bildirimi.
  > Not: E-posta, `BACKUP_NOTIFY_EMAIL` ile. Slack bağlanmadı.
- [x] **Aylık geri yükleme testi** (staging'e restore) için bir prosedür `docs/deployment.md`'ye yazılacak.
  > Not: `docs/deployment.md` → 6c. İlk gerçek geri yükleme testi staging kurulunca yapılacak.

### 2.6 CI/CD
- [x] Mevcut CI (Pint + test + widget build) korunacak; eklenecekler: PHPStan/Larastan (level 5+), `composer audit`, `npm audit`.
  > Not: Larastan seviye 5, 43 kayıtlık baseline ile (ilişki generic'leri eklenerek 128'den indirildi). Eklerken `composer audit` 74 uyarı (laravel/framework için 1 kritik dahil) ve `npm audit` yüksek/kritik açıklar gösterdi; bağımlılıklar güncellendi, şu an ikisi de 0. Deploy workflow'u 2.2 kararlarını bekliyor. CI backend testleri MySQL 8.4 + Redis servisiyle, phpredis istemcisiyle ve `--fail-on-skipped` ile koşuyor; phpredis, Redis bağlantısı ve `mysqldump` ayrı bir adımda önceden kontrol ediliyor.
- [ ] `main` → staging'e otomatik deploy; tag/release → production'a deploy (zero-downtime, Forge/Envoyer veya GitHub Actions).
- [ ] Deploy sırasında `migrate --force`, `config:cache`, `route:cache`, `view:cache`, `horizon:terminate`, widget build ve CDN cache purge.

### 2.7 İzleme ve loglama
- [x] Sentry (backend + widget) entegrasyonu; kiracı (client_id) ve bot_id context'i eklenecek.
  > Not: DSN boşsa kapalı; hesap bekleniyor. client_id ve bot_id Laravel Context ile log'lara ve kuyruktaki job'lara da taşınıyor. Widget'ta `VITE_SENTRY_DSN` yoksa Sentry pakete hiç girmiyor; widget yalnızca `bot_public_key` etiketliyor (iç ID'ler public API'de yok).
- [ ] Uptime izleme: panel, API sağlık endpoint'i (`/up`), widget CDN.
- [ ] Superadmin'deki "Hata Logları" ekranı Sentry'ye yönlendiren bir linke dönüştürülecek veya kaldırılacak.
- [x] Claude API maliyet takibi: her teklif için kullanılan token sayısı `offers` tablosuna kaydedilecek, superadmin dashboard'da günlük/aylık maliyet gösterilecek.
  > Not: Maliyet üretim anındaki liste fiyatıyla USD olarak saklanıyor (`config/claude.php` → `pricing`). AI soru önerisi ve şablon üretimi çağrıları teklife bağlı olmadığı için bu karta dahil değil.

### 2.8 E-posta
- [x] Gmail SMTP bırakılacak → transactional sağlayıcı (Resend/Postmark/SES).
  > Not: Kod tarafı hazır: `MAIL_MAILER=resend`, yerelde Mailpit. Resend seçiliyken panelden girilen SMTP ayarı artık varsayılan mailer'ı ezmiyor (önceden koşulsuz `smtp`'ye geçiyordu). Canlıya alma Resend hesabı ve domain doğrulamasını bekliyor.
- [ ] Ürün domaininde SPF, DKIM, DMARC kayıtları.
- [ ] Bounce/complaint webhook'ları ile teklif e-postası teslim durumu `offers.email_status`'a yansıtılacak.

### 2.9 Güvenlik sertleştirme
- [x] `config/cors.php` yayımlanacak (şu an yok, framework varsayılanı `*` geçerli). API CORS `*` yerine: widget CDN origin'i + izin verilen bot domainleri.
- [x] Rate limit'ler gözden geçirilecek (login, register, şifre sıfırlama, widget API).
  > Not: **Bulgu:** İsimsiz `throttle:X,1` tüm uçlarda aynı IP sayacını paylaşıyordu; isimli limiter'lara geçildi. `confirm-password` rotasında hiç limit yoktu, eklendi. Widget limiti IP+bot başına 120/dk oldu.
- [x] Security header'ları (CSP, HSTS, X-Frame-Options; widget iframe'i için uygun istisnalar).
  > Not: Tam CSP şimdilik Report-Only. Panel `unpkg.com/lucide@latest` ve jsDelivr `chart.js`'i sürüm sabitlemeden ve SRI olmadan yüklüyor; tedarik zinciri riski taşıdığı için bunlar Vite paketine alınmalı (Faz 6/UI). Widget CDN'inin Nginx header'ları `docs/deployment.md` → 5'te.
- [ ] Google OAuth consent screen "Production"a alınacak (gizlilik politikası URL'i gerekli → Faz 7).

---

## Faz 3 — Ödeme ve Abonelik Yeniden Yapılanması

**Amaç:** Güvenilir, test edilmiş, yasal gereklilikleri karşılayan bir abonelik akışı.

### 3.1 Tespit edilen hatalar (öncelikli)

> B1, B2 ve B8 Faz 1.4'te hızlı düzeltme olarak kapatılır; burada sadece yeni yapıyla uyumu doğrulanır.

| # | Sorun | Yer | Sonuç |
|---|---|---|---|
| B1 | İptal edilen abonelik hiçbir zaman `canceled` durumuna geçmiyor; dönem bitince de `active` kalıyor | `SubscriptionController::cancel`, `ChargeDueSubscriptions` | İptal eden kullanıcı ürünü süresiz ücretsiz kullanır |
| B2 | iyzico'ya sahte alıcı bilgisi gidiyor (TC `11111111111`, tel `+905000000000`, şehir hep İstanbul); onboarding'de toplanan fatura bilgileri kullanılmıyor | `IyzicoClient::buyerFor`, `addressFor` | Canlıda red/uyumsuzluk riski |
| B3 | Deneme süresi fiilen yok; panele girmeden ödeme zorunlu | `EnsureOnboardingComplete`, `Client::hasActiveSubscription` | Düşük dönüşüm |
| B4 | iyzico webhook'u yok; 3DS sonrası pencere kapanırsa para çekilir, abonelik aktifleşmez | `PaymentCallbackController` | Parası alınmış ama hizmet alamayan müşteri |
| B5 | Plan değişikliğinde dönem bugünden başlıyor, kalan süre yanıyor; upgrade/downgrade mantığı yok | `PaymentCallbackController` | Müşteri kaybı/şikâyet |
| B6 | Plan fiyatı değişince mevcut aboneler bir sonraki yenilemede habersiz yeni fiyattan çekiliyor | `ChargeDueSubscriptions` (`priceFor` yenilemede çağrılıyor) | Tüketici mevzuatı ve güven sorunu |
| B7 | Başarısız tahsilat sonsuza kadar her gün tekrar deneniyor, müşteriye bildirim yok; ödeme sonradan alınsa botlar tekrar aktifleşmiyor | `ChargeDueSubscriptions::recordFailure`, `Subscription::booted` | Sessiz kayıp |
| B8 | `subscription_payments.conversation_id` unique değil; replay koruması sadece uygulama seviyesinde | migration | Eşzamanlı callback'te çift kayıt |
| B9 | Fatura (e-Arşiv/e-Fatura) kesilmiyor | — | Yasal zorunluluk |

### 3.2 Yeni abonelik modeli
- [x] K3 kararı doğrultusunda **iyzico Abonelik API**'sine geçiş değerlendirilecek: ürün/fiyat planı iyzico'da tanımlanır, yenileme, retry ve kart güncelleme iyzico tarafından yönetilir. Uygun değilse mevcut yapı aşağıdaki maddelerle düzeltilecek.
  > Not (2026-12-05): Karşılaştırma `docs/decisions/odeme-altyapisi.md`'de. Öneri: mevcut yapının düzeltilmesi (Abonelik API'sinde 3DS yok, Kart Saklama ile birlikte kullanılamıyor, kayıtlı kartlar taşınamıyor; kartsız deneme, oransal ücret ve dunning yine bizde kalıyor). **Karar: Seçenek B onaylandı (2026-12-05).** iyzico'ya sorular: `docs/decisions/iyzico-sorular-eposta.md`.
- [x] Abonelik durum makinesi netleştirilecek ve dokümante edilecek:
  `trialing → active → past_due → (grace) → canceled/expired`, ayrıca `active → cancel_scheduled → canceled`.
  > Not (2026-12-05, Faz 3a): Diyagram ve durum tablosu `docs/architecture.md` → "Abonelik durum makinesi". `expired` = deneme ödeme olmadan bitti. `cancel_at_period_end` kolonu kaldırıldı, yerini `cancel_scheduled` durumu aldı.
- [x] Tüm durum geçişleri tek bir servis sınıfında toplanacak (controller'lar ve komutlar doğrudan `status` yazmayacak).
  > Not (2026-12-05, Faz 3a): `App\Services\Billing\SubscriptionLifecycle`. Model, servis dışından gelen durum yazımını `LogicException` ile reddediyor.
- [x] Abone olunduğu andaki fiyat abonelikte saklanacak; fiyat değişiklikleri sadece yeni abonelere veya bildirimden X gün sonra uygulanacak (B6).
  > Not (2026-12-05, Faz 3b): X = 30 gün; artış bildirimden en az 30 gün sonra başlayan ilk yenilemede, indirim sıradaki yenilemede. `PriceChangeNotifier`, `PriceChangeMail`.

### 3.3 Akış düzeltmeleri
- [x] **Deneme süresi (K6):** Kayıt → profil → panel; kart istemeden 14 gün deneme. Deneme bitmeden 3 gün ve 1 gün önce e-posta. Bittiğinde botlar duraklatılır, panel "plan seç" ekranına yönlendirir (B3).
- [x] **Webhook:** iyzico bildirim (webhook) endpoint'i eklenecek, imza doğrulaması yapılacak; callback ve webhook aynı idempotent işleyiciye düşecek (B4).
  > Not (2026-12-05, Faz 3b): `POST payment/iyzico/webhook`, `X-IYZ-SIGNATURE-V3`. Ortak işleyici `CheckoutService::complete`; token ↔ conversationId eşlemesi cache yerine `payment_checkouts` tablosunda. Canlıda iyzico panelinden bildirim URL'i tanımlanmalı (bkz. `docs/payment-test-checklist.md`).
- [x] **İptal:** (Temel düzeltme Faz 1.4'te.) Kullanıcı dönem bitmeden iptali geri alabilsin; iptal nedeni sorulsun (B1).
  > Not (2026-12-05, Faz 3a): Neden isteğe bağlı (liste + serbest not), `cancellation_reason` kolonunda. Başarılı ödemede abonelik yüzünden duraklatılan botlar tekrar açılıyor (superadmin'in banladıkları hariç); dunning e-postaları Faz 3b'de.
- [x] **Plan değişikliği:** Upgrade hemen uygulanır, kalan süre oransal olarak mahsup edilir (veya fark tahsil edilir); downgrade dönem sonunda uygulanır (B5).
  > Not (2026-12-05, Faz 3b): Hesap `docs/architecture.md` → "Fiyat kilidi ve plan değişikliği". Aylık → yıllık upgrade, yıllık → aylık downgrade sayılıyor; artan kredi `credit_balance`'ta.
- [x] **Dunning:** Başarısız tahsilatta müşteriye e-posta (kart güncelleme linkiyle), 3 deneme (gün 1, 3, 7), sonra `canceled`. Başarılı ödemede botlar otomatik tekrar aktif (B7).
- [x] **Kart güncelleme** ekranı (yeni kartla checkout, eski kart token'ı değiştirilir).
  > Not (2026-12-05, Faz 3b): Aktif abonede 1 TL doğrulama tahsilatı, hemen iptal (iade) ediliyor; past_due'da gecikmiş yenileme yeni kartla ödeniyor. 1 TL yaklaşımı iyzico'ya soruldu (`docs/decisions/iyzico-sorular-eposta.md` 12. soru).
- [x] Yenileme tahsilatlarında `iyzico_payment_id` için de unique index (B8'in devamı).
- [x] `PaymentCallbackController`: iyzico ödemeyi başarıyla aldıktan sonra kayıt transaction'ı beklenmedik bir hatayla (unique ihlali dışında) geri alınırsa `iyzico_payment_id` ve `conversation_id` ile `Log::critical` yazılsın. Şu an bu durumda para çekilmiş ama ödeme kaydı ve abonelik yok; elle eşleştirme için iz kalmalı.
  > Not (2026-12-05): Faz 1.4 sonrası tespit edildi; webhook (B4) gelene kadar tek iz bu log olacak.
  > Not (2026-12-05, Faz 3b): `CheckoutService::complete` ve `PlanChanger` içinde. Checkout `pending` kaldığı için webhook tekrarı kaydı yeniden dener.

### 3.4 Faturalama
- [ ] Bir e-Arşiv/e-Fatura entegratörü seçilecek (Paraşüt, Logo, Uyumsoft vb. — API'si olan); her başarılı ödemede otomatik fatura kesilip müşteriye e-postayla gönderilecek, panelde "Faturalarım" listesi (B9).

### 3.5 Test
- [ ] Kurumsal müşteride iyzico `buyer.identityNumber` alanına VKN gönderilmesi (Faz 1.4 / B2 kararı) iyzico ile doğrulanacak: sandbox'ta ve canlı hesapla kabul edildiği teyit edilecek, edilmiyorsa iyzico'nun önerdiği değerle değiştirilecek.
- [x] `IyzicoClient` interface'e alınacak, testlerde fake implementasyon kullanılacak.
  > Not (2026-12-05, Faz 3a): `IyzicoGateway` arayüzü, `tests/Fakes/FakeIyzicoGateway.php`.
- [x] Senaryo testleri (her biri ayrı feature test):
  > Not (2026-12-05): `tests/Feature/Billing/`: CheckoutFlowTest, WebhookTest, PaymentIdempotencyTest, DunningTest, SubscriptionCancellationTest, PlanChangeTest, PriceLockTest, TrialTest, CardUpdateTest, SubscriptionLifecycleTest.
  - İlk abonelik başarılı / 3DS reddi / kullanıcı pencereyi kapattı (webhook ile tamamlanma)
  - Aynı callback'in iki kez gelmesi (idempotency)
  - Yenileme başarılı / kart reddi → dunning → kurtarma / dunning → iptal
  - İptal → dönem sonu → `canceled` → botlar pasif
  - Upgrade (oransal) / downgrade (dönem sonu)
  - Plan fiyatı değişti → mevcut abone eski fiyattan yenilenir
  - Deneme süresi bitişi
- [x] `docs/payment-test-checklist.md`: iyzico sandbox test kartlarıyla staging'de elle yapılacak adım adım kontrol listesi.

---

## Faz 4 — Plan, Kota ve Kullanım Yönetimi

**Amaç:** Paketlerin gerçekten farklılaşması ve maliyetin kontrol altında olması.

- [ ] `plans` tablosuna sayısal limitler: bot sayısı, aylık tamamlanan oturum/teklif kotası, bilgi bankası kaynak sayısı (sayfa/dosya), ekip üyesi sayısı.
- [ ] Sabit `MAX_DAILY_OFFERS_PER_BOT = 50` kaldırılıp plan kotasına bağlanacak; kötüye kullanıma karşı ayrıca global bir güvenlik tavanı kalacak.
- [ ] `feature_flags` varsayılanı `true` yerine `false` olacak; mevcut planlar migration ile açıkça işaretlenecek.
- [ ] Kullanım sayaçları (aylık) + panelde "Kullanım" kartı (%80'de uyarı e-postası, %100'de davranış: teklif üretimi durur ama ziyaretçi cevapları kaydedilmeye devam eder).
- [ ] Superadmin: hesap bazında kullanım ve Claude maliyeti görünümü; manuel kota artırma/kampanya kodu.
- [ ] İndirim/kupon kodu desteği (ilk ay %X, yıllık ödemede indirim).

---

## Faz 5 — AI Bilgi Bankası ve Kolay Eğitim

**Amaç:** Kullanıcı sadece site adresini girsin; AI işletmeyi kendisi öğrensin, kullanıcı sadece onaylasın.

### 5.1 Veri modeli
- [ ] `knowledge_sources` (client_id, type: website/page/file/text, url/path, status, last_synced_at, hata mesajı)
- [ ] `knowledge_chunks` veya yapılandırılmış özet: işletme profili, hizmetler, fiyatlar, SSS, iletişim dili, hedef kitle, farklılaştırıcılar.
- [ ] Mevcut `packages` tablosu "Hizmetler / Fiyatlar" olarak yeniden konumlanacak: kaynağı `auto` (taramadan) veya `manual` olabilir; manuel giriş zorunlu değil.

### 5.2 Site tarama
- [ ] Onboarding'in ilk adımı: "Web sitenizin adresi". Ana sayfa + sitemap/iç linklerden en fazla N sayfa (plan limitine göre) taranır (K7).
- [ ] Tarama kuyrukta çalışır, panelde ilerleme gösterilir.
- [ ] Taranan içerikten Claude ile yapılandırılmış **İşletme Profili** çıkarılır (JSON şema ile): sektör, açıklama, hizmetler (ad, açıklama, fiyat/fiyat aralığı, teslim süresi), SSS, ton önerisi, hedef kitle.
- [ ] Haftalık/aylık otomatik yeniden tarama (opsiyonel, plana bağlı) ve "şimdi yeniden tara" butonu.
- [ ] robots.txt'ye saygı, sayfa başına boyut ve toplam token limiti.

### 5.3 Ek kaynaklar
- [ ] PDF/DOCX/XLSX yükleme (katalog, fiyat listesi, broşür) → metin çıkarılır, profile işlenir.
- [ ] Serbest metin notları ("AI'ın bilmesi gerekenler", "asla söylememesi gerekenler").

### 5.4 Onay ve düzenleme ekranı
- [ ] "İşletme Bilgi Bankası" sayfası: AI'ın çıkardığı her bölüm kart olarak gösterilir, kullanıcı düzenler/onaylar/siler. Kaynağı (hangi sayfadan geldiği) gösterilir.
- [ ] Fiyat bilgisi bulunamazsa kullanıcıdan özellikle istenir (AI'ın fiyat uydurmasını engellemek için).

### 5.5 Akış ve teklif üretimi
- [ ] Bilgi bankasından **soru akışı otomatik önerilir** (mevcut `QuestionSuggestionPromptBuilder` genişletilir).
- [ ] `OfferPromptBuilder` yeni bilgi bankasını kullanacak şekilde güncellenir; prompt caching ile maliyet düşürülür (işletme profili sabit system prompt bölümü).
- [ ] Teklifte sadece bilgi bankasındaki fiyatlar kullanılır; fiyat yoksa "size özel fiyat için iletişime geçeceğiz" kalıbı.
- [ ] **Önizleme / Deneme alanı:** Kullanıcı panelde akışı sahte ziyaretçi gibi doldurur, üretilecek teklifi e-posta önizlemesi olarak görür (gönderilmez, kotadan düşmez ya da ayrı düşük limitli sayılır).
- [ ] Teklif kalitesi geri bildirimi: kullanıcı üretilen teklifleri 👍/👎 ile işaretler, notu bilgi bankasına eklenebilir.

---

## Faz 6 — Tasarım Revizyonu

**Amaç:** Landing, panel, widget ve e-postaların tutarlı, modern ve güven veren bir görünüme kavuşması.

### 6.1 Tasarım sistemi (önce bu)
- [ ] Marka: logo, renk paleti (light/dark), tipografi, ikon seti, köşe/gölge/boşluk ölçekleri (K1 sonrası).
- [ ] Ekran mockup'ları **kodlamadan önce** hazırlanıp onaylanacak: landing, kayıt/onboarding, dashboard, bilgi bankası, akış editörü, oturum detayı, abonelik.
- [ ] Ortak bileşen kütüphanesi (buton, input, kart, tablo, modal, boş durum, toast, badge, skeleton).

### 6.2 Landing (ön yüz)
- [ ] Yeni bilgi mimarisi: hero (net değer önerisi + canlı widget demosu), nasıl çalışır (3 adım), örnek teklif çıktısı, sektör örnekleri, fiyatlandırma (gerçek planlardan), SSS, güven unsurları, CTA.
- [ ] Landing sitesindeki widget gerçek bir demo bot ile çalışacak.
- [ ] SEO: meta, OG, sitemap, hız (Lighthouse 90+).
- [ ] Hukuki sayfalar footer'da (Faz 7).

### 6.3 Panel
- [ ] K4 kararına göre teknoloji (Blade+Alpine baştan tasarım veya Inertia+React).
- [ ] Yeni bilgi mimarisi (önerilen menü): Genel Bakış · Botlar (Akış, Görünüm, Teklif Şablonu, Kurulum) · Bilgi Bankası · Oturumlar/Leadler · Raporlar · Ayarlar (Profil, Ekip, Abonelik, Faturalar, Entegrasyonlar).
- [ ] **İlk kullanım deneyimi:** kayıt → site adresi → AI tarar → önerilen akış → önizleme → kurulum kodu. Hedef: 10 dakikada canlı bot. İlerleme çubuğu ile kontrol listesi.
- [ ] Boş durumlar, yükleme durumları, hata mesajları tek tek ele alınacak.
- [ ] Mobil uyumlu panel.
- [ ] Superadmin paneli aynı tasarım sistemiyle sadeleştirilecek.

### 6.4 Widget
- [ ] Görsel revizyon (yeni tasarım sistemiyle uyumlu, ama müşterinin markasına uyarlanabilir).
- [ ] Erişilebilirlik (klavye, ekran okuyucu, kontrast), mobil tam ekran modu.
- [ ] Paket boyutu ve ilk yükleme süresi ölçülüp optimize edilecek.

### 6.5 E-posta şablonları
- [ ] Teklif e-postası şablonları (classic/modern/corporate) yenilenecek; tüm sistem e-postaları (doğrulama, şifre sıfırlama, deneme bitiyor, ödeme başarısız, fatura) tek tasarım dilinde.

---

## Faz 7 — Hukuki ve Uyumluluk

> Not: Bu bölüm teknik gereksinimleri listeler; metinlerin içeriği bir hukukçuya onaylatılmalı.

- [ ] KVKK aydınlatma metni (panel kullanıcıları için) ve **widget ziyaretçileri için** aydınlatma + açık rıza adımı (widget'ın ilk ekranında, müşteri tarafından metni özelleştirilebilir).
- [ ] Yurt dışına veri aktarımı: ziyaretçi cevaplarının Claude API'ye (ABD) gönderilmesi için gerekli rıza/sözleşme mekanizması; Anthropic'in veri işleme koşulları (DPA) incelenecek.
- [ ] Müşteri ile veri işleyen sözleşmesi (müşteri = veri sorumlusu, Dreambot = veri işleyen).
- [ ] Kullanım koşulları, gizlilik politikası, çerez politikası (+ çerez banner'ı landing ve panelde).
- [ ] Mesafeli satış sözleşmesi ve ön bilgilendirme formu (checkout'ta onay kutusu, kayıt altına alınır).
- [ ] Veri saklama süreleri: ziyaretçi verisi ve yüklenen dosyalar X ay sonra otomatik silinir/anonimleştirilir (plana göre ayarlanabilir).
- [ ] Hesap silme ve veri dışa aktarma (self-servis).
- [ ] Teklif e-postalarında ticari ileti mevzuatına uygunluk (İYS gerekliliği değerlendirilecek).

---

## Faz 8 — Yeni Özellikler (Backlog)

Öncelik ürün sahibiyle birlikte belirlenecek. Önerilen sıra:

- [ ] **Teklif takibi:** e-posta açılma ve link tıklanma takibi; oturum detayında zaman çizelgesi.
- [ ] **Lead yönetimi (mini CRM):** her oturum bir lead; durum (yeni / iletişime geçildi / kazanıldı / kaybedildi), not, atanan kişi.
- [ ] **Bildirimler:** yeni lead geldiğinde e-posta / Slack / Telegram / WhatsApp bildirimi.
- [ ] **Randevu:** teklif sonunda takvim bağlantısı (Calendly / Google Calendar).
- [ ] **Entegrasyonlar:** webhook (her tamamlanan oturumda JSON POST), Zapier/Make, HubSpot/Pipedrive.
- [ ] **Ekip üyeleri:** bir hesaba birden fazla kullanıcı, rol (sahip / editör / görüntüleyici).
- [ ] **Serbest AI sohbet modu:** sabit sorular yerine bilgi bankasına dayalı serbest sohbet, sonunda teklif.
- [ ] **WhatsApp'a devretme** butonu (ziyaretçi isterse insanla konuşmaya geçer).
- [ ] **A/B test:** iki akış veya iki teklif şablonu arasında trafik bölme, dönüşüm karşılaştırması.
- [ ] **Çoklu dil:** widget ve teklifin ziyaretçinin diline göre üretilmesi (paneldeki çeviri sistemi genişletilir).
- [ ] **Ajans modu:** bir hesabın birden fazla müşteri işletmesini yönetmesi (beyaz etiket opsiyonel).

---

## Faz 9 — Yayın Öncesi Kontrol Listesi

- [ ] Staging'de uçtan uca senaryo: kayıt → deneme → site tarama → akış → widget kurulumu → ziyaretçi teklifi alır → abonelik ödemesi → fatura.
- [ ] `docs/payment-test-checklist.md`'deki tüm sandbox senaryoları geçti.
- [ ] iyzico canlı hesap onayı ve canlı API anahtarları; Google OAuth production; e-posta domain doğrulaması.
- [ ] Yedekten geri yükleme testi yapıldı.
- [ ] Sentry ve uptime alarmları test edildi (bilerek hata üretip bildirimin geldiği görüldü).
- [ ] Yük testi: widget API'si ve teklif kuyruğu beklenen trafiğin 5 katında denendi.
- [ ] Hukuki metinler yayında, checkout'ta onay kutuları çalışıyor.
- [ ] Destek kanalı (e-posta / canlı destek) ve durum sayfası hazır.
- [ ] Kapalı beta: 5–10 gerçek işletme ile 2–4 hafta.

---

## Uygulama Sırası ve Bağımlılıklar

```
Faz 0 (kararlar)
   └── Faz 1 (temizlik)
          └── Faz 2 (altyapı) ───────────────┐
                 ├── Faz 3 (ödeme) ── Faz 4 (kota)  │
                 └── Faz 5 (AI bilgi bankası)       │
                         └── Faz 6 (tasarım)*       │
                                 └── Faz 7 (hukuki) ┘
                                         └── Faz 9 (yayın) → Faz 8 (yeni özellikler)
```

\* Faz 6.1 (tasarım sistemi ve mockup'lar) Faz 2–5 ile **paralel** yürütülebilir; ancak panel ekranlarının kodlanması Faz 5 tamamlandıktan sonra yapılmalı, çünkü onboarding ve bilgi bankası ekranları baştan değişiyor.

**Neden bu sıra:** Altyapı olmadan ödeme ve AI özelliklerini güvenle test edecek staging yok. Ödeme hataları gelir kaybına doğrudan yol açıyor. AI bilgi bankası onboarding'i değiştirdiği için tasarımdan önce gelmeli; aksi halde aynı ekranlar iki kez tasarlanır.

---

## Açık Sorular (ürün sahibi yanıtlayacak)

1. Ürün adı ve domain ne olacak? (K1)
2. Panel teknolojisi: Blade'de kalınsın mı, Inertia + React'e mi geçilsin? Örnek alınan bir ürün/tasarım var mı? (K4)
3. Sadece Türkiye mi, yurt dışı da hedefleniyor mu? (K2)
4. Faz 8'deki özelliklerden hangileri yayın öncesine (MVP'ye) alınmalı?
5. Planlar ve fiyatlar: kaç plan, hangi limitler, deneme süresi kaç gün?
