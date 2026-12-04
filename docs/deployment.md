# Deploy Rehberi

Bu doküman uygulamanın bir Ubuntu/Debian sunucuya nasıl kurulduğunu, nasıl güncellendiğini
ve geçmişte yaşanmış işletim sorunlarını (gotcha'lar) anlatır. Sunucuya özgü gizli bilgiler
(IP, kullanıcı adı, domain, şifre, API anahtarı) **bu dosyada tutulmaz**. Örneklerde
`panel.example.com` ve `cdn.example.com` yer tutucu olarak kullanılır.

> Hedef mimari (Forge/Ploi, Redis, R2, staging, Sentry vb.) için bkz. `yol-haritasi.md` Faz 2.
> Bu dosya **mevcut** tek sunuculu kurulumu belgeler.

## ⛔ Kesin kurallar

- Production'da **asla** `migrate:fresh`, `migrate:reset`, `db:wipe` veya `--env=X` bayraklı
  artisan komutu çalıştırılmaz. Geçmişte izole sanılan bir kopyada `--env=testing` ile
  çalıştırılan `migrate:fresh`, ayrı bir `.env.testing` olmadığı için sessizce production
  `.env`'ine düştü ve canlı veritabanını sildi. Veri, sunucudaki tek yedekten geri yüklendi;
  yedek ile silinme anı arasındaki veri kayboldu.
- Testler yalnızca yerelde/CI'da `php artisan test` ile çalıştırılır (phpunit.xml kendi env
  override'larını uygular).
- SSH private key'i hiçbir zaman git'e, e-postaya veya bulut senkronizasyonuna konmaz.

## Mevcut mimari

| Katman | Teknoloji | Nasıl servis edilir |
|---|---|---|
| Panel + API | Laravel 13 (PHP 8.3+) | Nginx + PHP-FPM |
| Veritabanı | MySQL 8.0+ | Aynı sunucuda |
| Queue worker | Redis + Laravel Horizon (`ai`, `mail`, `default` kuyrukları) | Supervisor ile `php artisan horizon` |
| Scheduler | `ChargeDueSubscriptions` (günlük 03:00), `ExpireCanceledSubscriptions` (saatlik) | cron → `php artisan schedule:run` |
| Widget (embed) | React + Vite → `index.html` + `embed.js` | Statik dosya, Nginx (ayrı subdomain) |
| AI | Claude API | Dış servis |
| E-posta | Resend (`MAIL_MAILER=resend`, `RESEND_API_KEY`); yerelde Mailpit | Dış servis. Gönderen domain Resend'de doğrulanmalı (SPF/DKIM DNS kayıtları). Resend seçiliyse panel SMTP ayarları varsayılanı ezmez; bot bazlı özel SMTP bundan bağımsız |

Widget'ın teklif üretimi kuyrukta çalışır (`ProcessOfferJob` → `SendOfferEmailJob`); worker
çalışmadan teklif üretilmez. Supervisor ve scheduler adımları atlanamaz.

## 1. Ön koşullar

```bash
sudo apt update && sudo apt upgrade -y
sudo add-apt-repository -y ppa:ondrej/php && sudo apt update
sudo apt install -y php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-bcmath php8.3-gd php8.3-intl php8.3-cli
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
sudo apt install -y mysql-server nginx supervisor certbot python3-certbot-nginx git
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash - && sudo apt install -y nodejs
```

PHP sürümü örnektir: kurulu sürümü `ls /run/php/` ve `systemctl list-units | grep fpm` ile
doğrulayıp Nginx `fastcgi_pass` ve servis adlarını ona göre yaz.

## 2. Veritabanı

```sql
CREATE DATABASE dreambot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dreambot'@'localhost' IDENTIFIED BY '<güçlü-şifre>';
GRANT ALL PRIVILEGES ON dreambot.* TO 'dreambot'@'localhost';
```

## 3. Backend

```bash
git clone <repo-url> /var/www/dreambot
cd /var/www/dreambot/backend
composer install --no-dev --optimize-autoloader
cp .env.example .env     # APP_*, DB_*, MAIL_*, ANTHROPIC_API_KEY, WIDGET_URL, PRODUCT_* doldurulur
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
npm ci && npm run build  # panelin kendi CSS/JS'i — atlanırsa her sayfa "Vite manifest not found" ile 500 döner
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache public/build
```

`db:seed` production'da çalıştırılmaz. Seeder'lar `fakerphp/faker` (require-dev) gerektirir.

## 4. Widget

```bash
cd /var/www/dreambot/widget
cp .env.example .env     # VITE_API_BASE_URL=https://panel.example.com
npm ci && npm run build  # çıktı: widget/dist/v1/ (index.html + embed.js)
```

Backend `.env`'indeki `WIDGET_URL`, widget'ın gerçekten servis edildiği adresle birebir aynı
olmalı. Panelin "Kurulum Kodu" ekranı bu değeri kullanır.

## 5. Nginx

Backend (`panel.example.com`): `root /var/www/dreambot/backend/public;`, standart Laravel
`try_files` + `fastcgi_pass unix:/run/php/php8.3-fpm.sock;`, `client_max_body_size 20M;`.

Widget (`cdn.example.com`): `root /var/www/dreambot/widget/dist/v1;`,
`add_header Cache-Control "no-cache";` (bugfix'ler müşteri sitelerine gecikmeden yansısın).

Güvenlik header'ları (Faz 2.9):
- **Backend**: uygulama kendisi gönderir (`App\Http\Middleware\SecurityHeaders`, `config/security.php`):
  `X-Frame-Options: SAMEORIGIN`, `frame-ancestors 'self'`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`,
  HTTPS'te HSTS. Tam CSP şimdilik **Report-Only**; `CSP_REPORT_URI` (ör. Sentry'nin security endpoint'i) ile
  ihlaller toplanıp temizlendikten sonra `CSP_ENFORCE_FULL=true`. Nginx'te bu header'ları tekrar EKLEMEYİN
  (çift header).
- **Widget CDN** müşteri sitelerinde iframe içinde açılır, bu yüzden `X-Frame-Options` GÖNDERİLMEMELİ.
  Önerilen Nginx header'ları:
  ```nginx
  add_header X-Content-Type-Options "nosniff" always;
  add_header Referrer-Policy "strict-origin-when-cross-origin" always;
  # Her sitede gömülebilir; script/stil index.html içinde inline (vite-plugin-singlefile).
  add_header Content-Security-Policy "frame-ancestors *; default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.bunny.net; font-src 'self' data: https://fonts.bunny.net; img-src 'self' data: https:; connect-src 'self' https://panel.example.com https://*.ingest.sentry.io; object-src 'none'; base-uri 'self'" always;
  add_header Strict-Transport-Security "max-age=31536000" always;
  ```
  `embed.js` müşteri sayfasında çalıştığı için onun CSP'si müşterinin sorumluluğunda; panelin "Kurulum
  Kodu" ekranında gerekirse `script-src`/`frame-src`/`connect-src`'ye CDN ve panel adresinin eklenmesi
  gerektiği belirtilmeli.
- **CORS** (`config/cors.php`): yalnızca `api/*`; izinli origin'ler `WIDGET_URL`, kayıtlı (yasaklı olmayan)
  bot domain'leri (`www.` dahil, production'da yalnızca https) ve `CORS_EXTRA_ORIGINS`.
- **Rate limit'ler** (`AppServiceProvider::configureRateLimiting`, değerler `config/security.php`): her uç
  kendi isimli sayacını kullanır. Widget: IP+bot başına 120/dk, IP başına toplam 600/dk
  (`RATE_LIMIT_WIDGET_*`). Rate limit sayaçları cache'te tutulur; Redis'e geçince tüm sunucular ortak sayar.

SSL: `sudo certbot --nginx -d panel.example.com -d cdn.example.com`.

## 6. Queue worker: Horizon (Supervisor ile) ve scheduler

Faz 2.3'ten itibaren kuyruklar Redis'te ve üç ayrı kuyruk var: `ai` (Claude çağrıları),
`mail` (teklif e-postaları), `default`. Worker'ları Horizon yönetir (`config/horizon.php`).
Panel `/horizon` adresinde ve yalnızca 2FA'lı superadmin'e açık.

```ini
[program:dreambot-horizon]
command=php /var/www/dreambot/backend/artisan horizon
directory=/var/www/dreambot/backend
autostart=true
autorestart=true
user=www-data
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/dreambot/backend/storage/logs/horizon.log
```

> ⚠️ Eski `queue:work` (database driver) kurulumundan geçerken: `.env`'de
> `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis` yapılmalı ve eski
> `dreambot-worker` Supervisor programı Horizon ile değiştirilmeli. Geçişten önce database
> kuyruğunda bekleyen iş kalmamalı (`php artisan queue:monitor database:default,database:ai,database:mail`).
> Session driver değiştiği için herkes bir kez yeniden giriş yapar. database driver'ında
> kalınacaksa worker mutlaka `queue:work --queue=ai,mail,default` ile çalışmalı; aksi halde
> teklif job'ları hiç işlenmez.

Cron: `* * * * * www-data php /var/www/dreambot/backend/artisan schedule:run >> /dev/null 2>&1`

## 6b. Dosya depolama: Cloudflare R2 (Faz 2.4)

İki bucket gerekir:
- **Özel bucket** (`AWS_BUCKET`): ziyaretçilerin chat'te yüklediği dosyalar. Public erişim
  KAPALI. Panel indirmesi yetki kontrolünden sonra `UPLOADS_DOWNLOAD_TTL` dakika geçerli
  presigned URL'ye yönlendirir.
- **Public bucket** (`AWS_PUBLIC_BUCKET`): avatar, bot maskotu, favicon/logo. Bucket'a
  custom domain (veya r2.dev) bağlanır ve `AWS_PUBLIC_URL` o adres olur. Maskot widget'ta
  müşteri sitelerinde gösterildiği için bu dosyalar imzasız ve önbelleklenebilir.

R2 API token'ı yalnızca bu iki bucket'a "Object Read & Write" yetkisiyle oluşturulur.
`.env` anahtarları için `backend/.env.example` → "Faz 2.4" bölümüne bakın.

Mevcut yerel dosyaları taşıma (kaynak silinmez, tekrar çalıştırmak güvenlidir; hedefte aynı
boyutta duran dosya atlanır):

```bash
# 1) AWS_* anahtarlarını .env'e ekle ama UPLOADS_DISK/MEDIA_DISK'i HENÜZ değiştirme.
php artisan config:clear
php artisan files:migrate-to-cloud --uploads-to=s3 --media-to=s3-public --dry-run
php artisan files:migrate-to-cloud --uploads-to=s3 --media-to=s3-public
# 2) .env: UPLOADS_DISK=s3, MEDIA_DISK=s3-public
php artisan config:clear
# 3) Arada yüklenmiş olabilecek dosyalar için bir kez daha:
php artisan files:migrate-to-cloud
```

Panelde bir dosya indirip bir avatarı kontrol ettikten sonra yerel kopyalar
(`storage/app/private/chat-uploads`, `storage/app/public/{avatars,mascots,site}`) elle kaldırılabilir.

## 6c. Yedekleme ve geri yükleme (Faz 2.5)

`spatie/laravel-backup` her gece veritabanını (`mysqldump --single-transaction`) ve yerel
disklerdeki yüklemeleri (`storage/app/private`, `storage/app/public`) şifreli bir zip olarak
`BACKUP_DISKS`'teki disk(ler)e yazar. Zamanlama `routes/console.php`'de:

| Saat | Komut | Ne yapar |
|---|---|---|
| 01:30 | `backup:clean` | Saklama politikasına göre eski yedekleri siler (7 gün hepsi, 30 gün günlük, 8 hafta haftalık, 4 ay aylık) |
| 02:00 | `backup:run` | Yeni yedek |
| 09:00 | `backup:monitor` | Son yedek 1 günden eskiyse ya da toplam boyut sınırı aşıldıysa `BACKUP_NOTIFY_EMAIL`'e bildirim |

Production `.env` gereksinimleri:
- `BACKUP_SCHEDULE_ENABLED=true`
- `BACKUP_DISKS=s3-backups` ve `BACKUP_AWS_BUCKET` (R2'de ayrı, özel bucket). Mümkünse yalnızca bu bucket'a
  yazma yetkili ayrı bir token (`BACKUP_AWS_ACCESS_KEY_ID` / `BACKUP_AWS_SECRET_ACCESS_KEY`).
- `BACKUP_ARCHIVE_PASSWORD`: uzun, rastgele. Parola yöneticisinde saklanmalı; kaybolursa yedekler açılamaz.
- `BACKUP_NOTIFY_EMAIL`: hata/sağlık bildirimlerinin gideceği adres.
- Sunucuda `mysqldump` (mysql-client) ve PHP `zip` eklentisi kurulu olmalı.

> ⚠️ `.env` yedeğe dahil DEĞİL. Özellikle **`APP_KEY`** kaybolursa şifreli alanlar (2FA secret'ları,
> bot SMTP şifreleri, panelden girilen entegrasyon anahtarları) ve oturumlar çözülemez. `.env`'in güncel bir kopyası parola yöneticisinde
> ayrıca saklanmalı.

Elle yedek almak / durumu görmek:

```bash
php artisan backup:run            # DB + dosyalar
php artisan backup:run --only-db  # yalnızca DB (büyük işlemlerden ve migration'lardan önce önerilir)
php artisan backup:list           # disklerdeki yedekler ve sağlık durumu
```

### Geri yükleme prosedürü

> ⛔ Geri yükleme mevcut veritabanının üzerine yazar. Önce o anki durumun yedeğini alın ve uygulamayı bakım
> moduna alın. Mümkünse önce **ayrı bir veritabanına** yükleyip kontrol edin.

1. **Bakım modu ve worker'ları durdurma**
   ```bash
   cd /var/www/dreambot/backend
   php artisan down
   php artisan horizon:terminate          # Supervisor yeniden başlatmasın diye: supervisorctl stop dreambot-horizon
   php artisan backup:run --only-db       # mevcut durumun son yedeği (geri dönüş noktası)
   ```
2. **Yedeği indirme ve açma** (R2'den; `backup:list` ile doğru tarihi seçin)
   ```bash
   mkdir -p /tmp/restore && cd /tmp/restore
   # Yedek dosyası R2 panelinden veya rclone/aws-cli ile indirilir:
   #   <BACKUP_AWS_BUCKET>/dreambot/YYYY-MM-DD-HH-MM-SS.zip
   7z x YYYY-MM-DD-HH-MM-SS.zip        # BACKUP_ARCHIVE_PASSWORD sorulur (AES-256; `unzip` desteklemeyebilir)
   ls db-dumps/                          # mysql-<veritabanı>.sql
   ```
3. **Önce ayrı bir veritabanında doğrulama** (önerilir)
   ```bash
   mysql -u <yetkili-kullanıcı> -p -e "CREATE DATABASE dreambot_restore_check CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u <yetkili-kullanıcı> -p dreambot_restore_check < db-dumps/mysql-*.sql
   mysql -u <yetkili-kullanıcı> -p dreambot_restore_check -e "SELECT COUNT(*) FROM users; SELECT COUNT(*) FROM subscriptions; SELECT MAX(created_at) FROM chat_sessions;"
   ```
4. **Asıl veritabanına yükleme**: dump `DROP TABLE IF EXISTS` + `CREATE TABLE` içerir, tablolar yedekteki hâline döner.
   Bu adımda `migrate:fresh` / `db:wipe` KULLANILMAZ.
   ```bash
   mysql -u <yetkili-kullanıcı> -p <production-veritabanı> < db-dumps/mysql-*.sql
   ```
5. **Dosyalar** (yalnızca yerel disk kullanılıyorsa; R2'deki dosyalar bu yedekte değildir)
   ```bash
   rsync -a /tmp/restore/private/ /var/www/dreambot/backend/storage/app/private/
   rsync -a /tmp/restore/public/  /var/www/dreambot/backend/storage/app/public/
   chown -R www-data:www-data /var/www/dreambot/backend/storage/app
   ```
6. **Uygulamayı açma**
   ```bash
   cd /var/www/dreambot/backend
   php artisan migrate --force   # yedek eski bir şemadaysa yalnızca eksik migration'ları uygular
   php artisan optimize:clear && php artisan optimize
   supervisorctl start dreambot-horizon
   php artisan up
   ```
7. **Doğrulama ve temizlik**: superadmin girişi, bir müşteri paneli, widget'ta yeni oturum, Horizon'da kuyruklar.
   Sonra `/tmp/restore` silinir (kişisel veri içerir) ve kontrol veritabanı düşürülür:
   `DROP DATABASE dreambot_restore_check;`

Geri yükleme en az üç ayda bir bu adımlarla ayrı bir veritabanına **denenmelidir**; hiç denenmemiş yedek
yedek sayılmaz.

## 7. Kod güncellemesi (redeploy)

```bash
cd /var/www/dreambot && git pull
cd backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan horizon:terminate   # Supervisor Horizon'u yeni kodla yeniden başlatır
sudo systemctl restart php8.3-fpm   # OPcache — aşağıya bak
```

Dosya sahipliği `www-data` ise `php artisan` ve `npm run build` komutları
`sudo -u www-data ...` ile çalıştırılmalı.

## 8. Doğrulama

```bash
curl -I https://panel.example.com/up     # 200
curl -I https://cdn.example.com/embed.js # 200
sudo supervisorctl status                # worker RUNNING
```

## Gotcha'lar

- **Tailwind class'ı eklendi ama görünmüyor:** panel CSS'i build zamanında derlenir. Blade'e
  daha önce kullanılmamış bir utility class eklendiyse `npm run build` çalıştırılmadan tarayıcı
  onu sessizce yok sayar.
- **`git pull` + `view:clear` sonrası eski görünüm:** PHP-FPM'in OPcache'i eski bytecode'u
  tutar. Her deploy'da PHP-FPM restart/reload edilmeli.
- **CSP'de `'unsafe-eval'` gerekli:** Panel Alpine.js kullanıyor; Alpine ifadeleri
  `new Function()` ile değerlendirir. `script-src` içinde `'unsafe-eval'` yoksa tüm Alpine
  etkileşimleri (tema butonu, toggle'lar, dropdown'lar) sessizce çalışmaz.
- **Nginx `sites-available` / `sites-enabled` ayrışması:** Bir sunucuda bunlar symlink yerine
  bağımsız dosyalar olarak bulundu; nginx yalnızca `sites-enabled`'ı okur. Düzenlemeden önce
  `diff` ile hangisinin canlı olduğunu doğrula.
- **Dosya yükleme limiti:** "file" tipi soru 5 MB'a kadar dosya kabul eder. PHP'nin varsayılan
  `upload_max_filesize=2M` değeri bunun altında kalırsa 2–5 MB arası dosyalar Laravel'e
  ulaşmadan reddedilir. `php.ini`: `upload_max_filesize=8M`, `post_max_size=10M`.
- **Cache'e Eloquent modeli koyma:** `CACHE_STORE=database` iken serialize edilmiş model,
  protected alan adlarındaki NUL byte'lar yüzünden `utf8mb4` kolonda bozulur ve
  `__PHP_Incomplete_Class` hatası verir. Model yerine `getAttributes()` dizisi cache'lenip
  `newFromBuilder()` ile geri kurulur (bkz. `SiteSetting::current()`,
  `FunnelReportService::topClients()`).
- **Bot `domain` alanı boşsa** origin kontrolü atlanır. Production'da her bot için gerçek
  müşteri domain'i girilmeli (bkz. `BotOriginGuard`).
- **`ANTHROPIC_API_KEY` boşsa** anket tamamlanır ama teklif üretilmez; job `failed` olur.
- **Gmail SMTP** günde ~500 e-posta ile sınırlı. Transactional sağlayıcıya geçiş Faz 2.8'de.
- **Entegrasyon ayarları** (Google OAuth, SMTP, Claude API) superadmin → Entegrasyonlar
  ekranından da girilebilir. Gizli alanlar DB'de `encrypted` cast ile saklanır ve
  `DynamicSettingsServiceProvider` ile config'e enjekte edilir. `.env` ile DB'deki değer
  farklıysa DB kazanır.
- **Yedekleme:** Mevcut kurulumda günlük yedek yalnızca sunucunun kendi diskine yazılıyor
  (offsite değil) ve zamanlamanın gerçekten çalıştığı doğrulanmadı. Offsite yedek Faz 2.5'te.

## Bilinen açık konular

- Google OAuth consent screen "Testing" modunda olabilir; gerçek kullanıcılar için yayınlanmalı
  (gizlilik politikası URL'i gerekir, bkz. Faz 7).
- Google ile kayıt olan kullanıcılar `company_name = "Yeni Şirket"` ile başlar; onboarding'in
  profil adımında düzeltilir.
- Yalnızca Google ile giriş yapan kullanıcılar (şifresi olmayan) `password.confirm` gerektiren
  akışlarda kilitlenebilir.
