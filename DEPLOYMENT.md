# VDS Deploy Rehberi (dreambot)

Bu doküman, bu repoyu bir Ubuntu/Debian VDS'e kurup canlıya almak için gereken tüm adımları
ve context'i içerir. VDS üzerinde çalışan bir Claude Code oturumuna bu dosyayı okutup
"bu rehberi uygula" demek yeterli olmalı.

## Mimari özeti

| Katman | Teknoloji | Nasıl servis edilir |
|---|---|---|
| Panel + API | Laravel 13 (PHP 8.3) | Nginx + PHP-FPM |
| Veritabanı | MySQL 8.0+ | Aynı VDS'te yerel MySQL servisi |
| Queue worker | Laravel Queue (`database` driver) | Supervisor ile 7/24 çalışan `php artisan queue:work` |
| Widget (embed) | React + Vite → tek `index.html` + `embed.js` | Statik dosya, Nginx (ayrı bir path/subdomain) |
| AI | Claude API (dış servis, API key gerekir) | — |
| E-posta | SMTP (gerçek bir sağlayıcı — Resend/SES/vb.) | — |

**Önemli:** Widget'ın teklif üretimi arka planda kuyruk (queue) ile çalışır
(`ProcessOfferJob` → `SendOfferEmailJob`). Bu job'lar bir worker çalışmadan asla
işlenmez — Supervisor adımı atlanamaz.

## 0. Ön koşullar (VDS'de)

```bash
sudo apt update && sudo apt upgrade -y

# PHP 8.3 + gerekli extension'lar
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-bcmath php8.3-gd php8.3-cli php8.3-common

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# MySQL
sudo apt install -y mysql-server
sudo mysql_secure_installation

# Node.js 20+ (widget build için)
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs

# Nginx + Supervisor + Certbot (SSL) + Git
sudo apt install -y nginx supervisor certbot python3-certbot-nginx git

# Claude Code CLI (VDS üzerinde bu rehberi uygulayacak oturum için)
npm install -g @anthropic-ai/claude-code
```

## 1. Repo'yu çek

Repo **private**, bu yüzden ya bir Personal Access Token ya da bir deploy key gerekir.

```bash
# PAT ile (kullanıcı adı olarak GitHub kullanıcı adını, şifre olarak PAT'i gir):
git clone https://github.com/AbdullahAyy/dreambot.git /var/www/dreambot
cd /var/www/dreambot
```

## 2. MySQL veritabanı ve kullanıcı oluştur

```sql
CREATE DATABASE dreambot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dreambot'@'localhost' IDENTIFIED BY 'GÜÇLÜ_BİR_ŞİFRE';
GRANT ALL PRIVILEGES ON dreambot.* TO 'dreambot'@'localhost';
FLUSH PRIVILEGES;
```

## 3. Backend kurulumu

```bash
cd /var/www/dreambot/backend
composer install --no-dev --optimize-autoloader
cp .env.example .env
```

`.env` dosyasında **mutlaka doldurulması gereken** alanlar (bunlar repoda yok, gizli bilgiler —
sen/kullanıcı elle girmeli):

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://panel.senindomainin.com          # gerçek domain
APP_KEY=                                          # aşağıdaki komutla üretilecek

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dreambot
DB_USERNAME=dreambot
DB_PASSWORD=GÜÇLÜ_BİR_ŞİFRE                       # yukarıda oluşturduğun

MAIL_MAILER=smtp                                  # gerçek SMTP sağlayıcısı (Resend/SES/vb.)
MAIL_HOST=...
MAIL_PORT=...
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=...

ANTHROPIC_API_KEY=sk-ant-...                      # gerçek Claude API key — bu olmadan
                                                   # teklif üretimi/e-posta hiç çalışmaz

WIDGET_URL=https://cdn.senindomainin.com          # widget'ın servis edileceği adres (adım 4)
```

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force   # opsiyonel: sadece bir superadmin + demo veri için
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache

sudo chown -R www-data:www-data /var/www/dreambot/backend/storage /var/www/dreambot/backend/bootstrap/cache
sudo chmod -R 775 /var/www/dreambot/backend/storage /var/www/dreambot/backend/bootstrap/cache
```

**Not (`db:seed` kullanacaksan):** Seeder'lar (`UserFactory` vb.) `fakerphp/faker` paketine ihtiyaç
duyar ama bu paket `require-dev`'de — `composer install --no-dev` ile kurulmaz. Seed atacaksan
`--no-dev` bayrağını kaldırıp düz `composer install` çalıştır (yukarıdaki adımı güncelle),
aksi halde `Call to undefined function Database\Factories\fake()` hatası alırsın.

**Backend'in kendi frontend build'i (unutulması kolay bir adım):** Yukarıdaki adımlar sadece
PHP tarafını kurar — panelin kendi CSS/JS'i (Tailwind, `resources/css/app.css` +
`resources/js/app.js`) ayrıca Vite ile build edilmeli, yoksa her sayfa
`Vite manifest not found` hatasıyla 500 döner:

```bash
cd /var/www/dreambot/backend
npm ci
npm run build
sudo chown -R www-data:www-data /var/www/dreambot/backend/public/build
```

## 4. Widget build

```bash
cd /var/www/dreambot/widget
cp .env.example .env
# .env içinde VITE_API_BASE_URL=https://panel.senindomainin.com (backend'in gerçek adresi)
npm ci
npm run build
```

Bu, `widget/dist/v1/` altına `index.html` + `embed.js` üretir. Bu klasörü Nginx'in widget
subdomain'i için root dizini yap (aşağıya bak).

## 5. Nginx yapılandırması

**Backend (panel + API)** — `/etc/nginx/sites-available/dreambot-backend`:

```nginx
server {
    listen 80;
    server_name panel.senindomainin.com;
    root /var/www/dreambot/backend/public;

    index index.php;
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

**Widget (statik dosyalar)** — `/etc/nginx/sites-available/dreambot-widget`:

```nginx
server {
    listen 80;
    server_name cdn.senindomainin.com;
    root /var/www/dreambot/widget/dist/v1;

    # Bir bugfix'in müşteri sitelerine yansıması gecikmesin diye agresif
    # immutable cache YOK (bkz. roadmap.md Faz 9.4 notu).
    add_header Cache-Control "no-cache";

    location / {
        try_files $uri $uri/ =404;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/dreambot-backend /etc/nginx/sites-enabled/
sudo ln -s /etc/nginx/sites-available/dreambot-widget /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx

# SSL (her iki domain için)
sudo certbot --nginx -d panel.senindomainin.com -d cdn.senindomainin.com
```

## 6. Queue worker (Supervisor) — ATLANAMAZ

`/etc/supervisor/conf.d/dreambot-worker.conf`:

```ini
[program:dreambot-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/dreambot/backend/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/dreambot/backend
autostart=true
autorestart=true
stopwaitsecs=3600
numprocs=2
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/dreambot/backend/storage/logs/worker.log
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status   # dreambot-worker RUNNING olmalı
```

## 7. DNS

İki A kaydı gerekir (VDS'nin IP'sine işaret eden):
- `panel.senindomainin.com` → panel + API
- `cdn.senindomainin.com` → widget statik dosyaları

## 8. Doğrulama

```bash
curl -I https://panel.senindomainin.com/login          # 200 dönmeli
curl -I https://cdn.senindomainin.com/embed.js          # 200 dönmeli
sudo supervisorctl status dreambot-worker               # RUNNING
```

Panelden bir bot oluştur, "Kurulum Kodu" bölümündeki `<script>` etiketinin
`https://cdn.senindomainin.com/embed.js` adresini gösterdiğini doğrula, gerçek bir test
sayfasına gömüp uçtan uca dene (bubble aç → soruları cevapla → Mailpit yerine artık gerçek
SMTP'ye e-posta düşmeli).

## 9. Kod güncellemesi (redeploy)

İlk kurulumdan sonra yeni bir commit'i canlıya almak için:

```bash
cd /var/www/dreambot && git pull

cd backend

# Blade/CSS (Tailwind class) değişikliği içeren HER commit'te ATLANAMAZ — aşağıdaki
# gotcha'ya bak. "Sadece Blade dosyasını değiştirdim, CSS build'e dokunmadım" diye
# düşünme: yeni bir Tailwind utility class'ı (örn. text-slate-100) kullandıysan, o class
# derlenmiş CSS'te YOKSA tarayıcı sessizce yok sayar — hiç hata vermez, sadece eski
# görünüm devam eder.
npm ci && npm run build
chown -R www-data:www-data public/build

php artisan view:clear
# route/config değiştiyse ayrıca:
# php artisan route:clear && php artisan route:cache
# php artisan config:clear && php artisan config:cache

# OPcache'i temizlemek için ATLANAMAZ — aşağıdaki gotcha'ya bak:
sudo systemctl restart php8.5-fpm   # sunucudaki gerçek PHP-FPM sürümüyle değiştir (bkz. systemctl list-units | grep fpm)
```

## 10. Sertleştirme durumu (2026-07-08 itibarıyla canlı sunucuda uygulandı)

Güvenlik denetimi sonrası dreambot-vds üzerinde uygulanan kalıcı değişiklikler — yeni bir
oturumda sunucuya bağlanmadan önce bunları bilmek gerekir:

- **SSH:** Root ile doğrudan giriş ve parola kimlik doğrulaması **kapalı**
  (`/etc/ssh/sshd_config.d/10-hardening.conf`). Bağlantı artık `ubuntu` kullanıcısı + SSH key
  ile yapılıyor, `sudo` şifresiz çalışıyor. Yerel `~/.ssh/config`'teki `dreambot-vds` alias'ı
  `User ubuntu` olarak güncellendi — `ssh dreambot-vds` yeterli, `root@` ile bağlanmayı deneme.
- **fail2ban:** Kurulu, `sshd` jail'i aktif (`/etc/fail2ban/jail.local` — 5 deneme/10dk,
  1 saat ban).
- **UFW:** Aktif, sadece `22` (SSH), `80` (panel+API), `443` (HTTPS), `8081` (widget'ın eski
  IP:port embed adresi, geriye dönük uyumluluk için hâlâ açık) izinli. Yeni bir port/servis
  eklersen `sudo ufw allow <port>/tcp` atlama — aksi halde UFW sessizce engeller.
- **TLS:** `chatbot.diyetio.com.tr` (panel+API) ve `cdn.chatbot.diyetio.com.tr` (widget) için
  Let's Encrypt sertifikası kurulu (certbot otomatik yeniler). `APP_URL`, `WIDGET_URL`,
  `SESSION_SECURE_COOKIE=true` buna göre ayarlı. Domain, Cloudflare'de DNS-only (gri bulut)
  modda — proxy'ye (turuncu bulut) geri döndürülürse SSL modu "Full (strict)" seçilmeli, aksi
  halde Cloudflare orijine bağlanamaz ("Host Error"). Bare-IP (`http://202.133.91.150/`)
  üzerinden panele artık erişilemiyor (404) — bu kasıtlı, certbot'un `--redirect` ayarının
  sonucu.
- **Yedekleme:** `/usr/local/bin/dreambot-backup.sh`, her gün 03:15'te (`/etc/cron.d/dreambot-backup`)
  MySQL dump + `storage/app/public` tar'ını `/var/backups/dreambot/`'a yazıyor, 14 gün rotasyon.
  Yerel diske yazıyor — offsite değil, VDS'in kendisi kaybolursa (disk arızası, sağlayıcı
  sorunu) bu yedekler de gider. Offsite kopya (S3/vb.) eklemek istersen bu script'i genişlet.
- **Dosya sahipliği:** `/var/www/dreambot` tamamen `www-data:www-data`. `ubuntu` kullanıcısı
  `git pull` yapabilir ama `php artisan` (storage/bootstrap-cache'e yazan komutlar) ve
  `npm run build` (paylaşılan kök `node_modules/` www-data sahipliğinde) komutlarını
  **`sudo -u www-data`** ile çalıştırmak gerekir — düz `ubuntu` ile çalıştırırsan "Permission
  denied" alırsın. Örnek: `cd backend && sudo -u www-data php artisan config:cache`.
- **Rate limiting:** `SessionController::complete()` bot başına günde en fazla 50 teklif
  üretimiyle sınırlı (`RateLimiter`, `offer-generation:{bot_id}` anahtarıyla) — genel IP bazlı
  throttle'dan bağımsız, Claude API/e-posta maliyetini sınırlamak için.

## Notlar / gotcha'lar

- **Dosya yükleme limiti (2026-07-11 itibarıyla canlıda uygulandı):** "file" tipi soru
  (bkz. `AnswerController::storeUploadedFile`) 5 MB'a kadar PDF/DOCX/CSV/XLSX kabul
  ediyor, ama PHP-FPM'in varsayılan `upload_max_filesize` (2M) bunun altındaydı — 2-5 MB
  arası dosyalar Laravel validasyonuna hiç ulaşmadan PHP seviyesinde sessizce reddediliyordu.
  `/etc/php/8.5/fpm/php.ini`'de `upload_max_filesize=8M`, `post_max_size=10M` olarak
  güncellenip `php8.5-fpm` restart edildi. Nginx `client_max_body_size` (20M,
  `dreambot-backend` site config'inde) zaten yeterliydi. **Yeni bir sunucuya kurulumda bu
  adım atlanmamalı** — varsayılan `php.ini` değerleri (genelde 2M/8M) dosya yükleme
  soru tipini sessizce kırar.
- **`WIDGET_URL`** (backend `.env`) ile widget'ın gerçekten servis edildiği adres birebir
  aynı olmalı — panelin "Kurulum Kodu" ekranı bu değeri okuyup embed kodunu üretiyor.
- Botların `domain` alanı boş bırakılırsa origin kontrolü atlanır (geliştirme kolaylığı) —
  **prod'da her bot için gerçek müşteri domain'i girilmeli**, aksi halde widget her yerden
  embed edilebilir hale gelir (bkz. `App\Services\BotOriginGuard`).
- `ANTHROPIC_API_KEY` boşsa: kullanıcılar anket akışını tamamlayabilir ama teklif hiç
  üretilmez/e-posta gitmez (job sessizce `failed` olur, `storage/logs/laravel.log`'da görünür).
- **Mail sağlayıcısı (2026-07-08 itibarıyla canlıda çözüldü):** `MAIL_MAILER=smtp`, gerçek Gmail
  SMTP bilgileriyle hem `.env`'de hem superadmin panelindeki Entegrasyonlar ayarında (DB) kayıtlı
  — teklif e-postaları gerçekten gönderiliyor (uçtan uca test edildi, `abdullahya001@gmail.com`'a
  test maili başarıyla ulaştı). Bireysel Gmail hesabının günde ~500 e-posta limiti olduğu
  unutulmamalı; hacim artarsa gerçek bir transactional sağlayıcıya (Resend/SES/vb.) geçilmeli.
- Composer/npm çalıştıktan sonra `storage/` ve `bootstrap/cache/` izinlerini tekrar kontrol et
  (deploy script'i her çalıştığında `www-data` sahipliğini bozabilir).
- **Bir Tailwind class'ı (renk, spacing vb.) değiştirdin ama panelde hiçbir şey değişmiyor:
  `npm run build` çalıştırmamışsındır.** Panelin CSS'i Vite ile *build zamanında* derlenir —
  `public/build/assets/*.css` statik bir dosyadır, sunucu `npm run dev`/Vite dev server
  çalıştırmıyorsa (normalde çalıştırmaz) her deploy'da elle yeniden derlenmesi gerekir. Blade
  dosyasına önceden hiç kullanılmamış yeni bir class (örn. `text-slate-100`) eklediğinde, o
  class derlenmiş CSS'te karşılığı olmadığı için tarayıcı sessizce yok sayar — konsolda hata
  çıkmaz, sadece değişiklik hiç uygulanmamış gibi görünür (2026-07-08'de "Script Etiketi"
  metni light temada okunmuyor" hatasının gerçek nedeni buydu; `view:clear` + PHP-FPM restart
  yeterli olmadı, `npm run build` çalıştırılınca düzeldi). Kural: Blade dosyasında yeni bir
  Tailwind utility class'ı kullanan her deploy'da `npm ci && npm run build &&
  chown -R www-data:www-data public/build` adımını atlama.
- **`git pull` + `view:clear` sonrası site hâlâ eski görünüyorsa: OPcache'i temizlememişsindir.**
  Laravel'in derlenmiş Blade dosyaları (`storage/framework/views/*.php`) dosya *yoluna* göre
  sabit bir isimde tutulur; `view:clear` bu dosyaları silip yeniden derlenmelerini sağlar ama
  PHP-FPM worker'larının belleğindeki OPcache, aynı dosya yolu için önbelleğe aldığı **eski
  bytecode'u** tutmaya devam edebilir. Çözüm: her kod güncellemesinden sonra PHP-FPM'i
  yeniden başlat/reload et (`sudo systemctl restart php8.5-fpm` — sürüm numarasını
  `systemctl list-units --type=service | grep fpm` ile doğrula). Bu adım atlanırsa değişiklik
  git'te ve diskte doğru olsa bile tarayıcıda eski hali görünmeye devam eder.
- Bu rehberin "PHP 8.3" referansları (adım 0, nginx `fastcgi_pass`) bir şablondur — kurulum
  sırasında hangi PHP sürümü kullanıldıysa (örn. `ondrej/php` PPA'sının o anki en güncel
  sürümü) nginx `fastcgi_pass` ve systemd servis adı ona göre değişir. Gerçek sürümü/soket
  yolunu varsaymak yerine `ls /run/php/` ve `systemctl list-units | grep fpm` ile doğrula.
- **CSP header `script-src` içinde `'unsafe-eval'` ATLANAMAZ (2026-07-24'te canlıda düzeltildi):**
  Panel Alpine.js kullanıyor (`x-data`/`x-on`/`x-show` — bkz. `layouts/app.blade.php`), Alpine
  ifadeleri dahili olarak `new Function()` ile değerlendiriyor, bu da CSP'de `unsafe-eval`
  gerektiriyor. Sunucudaki nginx config'ine (repo'da değil, elle eklenmiş) bu direktif olmadan
  `Content-Security-Policy: script-src 'self' 'unsafe-inline' https://unpkg.com;` yazılmışsa,
  tarayıcı TÜM Alpine etkileşimlerini (tema dark/light butonu, bot aktif/pasif toggle'ı, profil
  dropdown'u, sidebar daraltma vb.) sessizce engeller — konsolda CSP violation hatası çıkar ama
  sayfa görünüşte "tepkisiz" kalır. Doğru değer: `script-src 'self' 'unsafe-inline' 'unsafe-eval'
  https://unpkg.com;`.
- **`/etc/nginx/sites-available/` ile `/etc/nginx/sites-enabled/` bu sunucuda symlink değil,
  BİRBİRİNDEN BAĞIMSIZ iki ayrı dosya** (normalde `sites-enabled/x` → `sites-available/x`
  symlink'i olması beklenir, burada değil). nginx sadece `sites-enabled/dreambot-backend`'i
  okur — `sites-available` dosyasını düzenleyip `nginx -t && systemctl reload nginx` çalıştırmak
  **hiçbir şeyi değiştirmez**, çünkü orası kullanılmıyor. Her nginx config değişikliğinde
  doğrudan `sites-enabled/dreambot-backend`'i düzenle (veya önce `diff` ile iki dosyayı
  karşılaştırıp hangisinin güncel olduğunu doğrula — `sites-enabled`'da ayrıca certbot'un
  eklediği bir `Strict-Transport-Security` header'ı da var, `sites-available`'da yok).
