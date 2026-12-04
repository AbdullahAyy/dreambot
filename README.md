# Dreambot

> Ürün adı henüz kesinleşmedi (bkz. `yol-haritasi.md` K1). Koddaki görünen ad `PRODUCT_NAME`
> config değerinden gelir.

İşletmelerin sitesine gömülen anket/chatbot widget'ı. Ziyaretçinin cevaplarına göre Claude ile
kişiselleştirilmiş teklif üretir ve e-postayla gönderir. Çok kiracılı SaaS, abonelikle satılır.

## Dokümantasyon

| Dosya | İçerik |
|---|---|
| [`yol-haritasi.md`](./yol-haritasi.md) | Ana yol haritası. İşler bu sırayla yapılır |
| [`docs/architecture.md`](./docs/architecture.md) | Mimari, veri modeli, akışlar |
| [`docs/deployment.md`](./docs/deployment.md) | Sunucu kurulumu, redeploy, gotcha'lar |
| [`docs/archive/`](./docs/archive/) | Eski roadmap'ler (v1, v2) |

## Proje yapısı

```
backend/   Laravel 13: panel, superadmin, widget API'si
widget/    React + Vite: müşteri sitelerine gömülen widget (embed.js)
postman/   Widget API'si için Postman koleksiyonu
docs/      Dokümantasyon
```

## Yerel kurulum

### Backend: Laravel Sail (Docker)

Gereksinim: Docker Desktop.

```bash
cd backend
cp .env.example .env
# Sail'in bağımlılıklarını kurmak için (yerelde PHP yoksa):
docker run --rm -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php83-composer:latest composer install
./vendor/bin/sail up -d            # Windows'ta WSL2 içinden çalıştırın
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed   # DemoSeeder: superadmin, 2 müşteri, botlar, oturumlar, teklifler
./vendor/bin/sail npm ci && ./vendor/bin/sail npm run build
./vendor/bin/sail artisan test
```

| Servis | Adres |
|---|---|
| Uygulama | http://localhost:8080 (`APP_PORT`) |
| Mailpit | http://localhost:8025 |
| MySQL | `localhost:3307` (`FORWARD_DB_PORT`) |
| Redis | `localhost:6379` (`FORWARD_REDIS_PORT`; Faz 2'ye kadar uygulama kullanmıyor) |

Demo hesapları (şifre: `password`): `superadmin@ornek.test`, `musteri1@ornek.test`,
`musteri2@ornek.test`. `DemoSeeder` production'da çalışmayı reddeder. Superadmin'ler için 2FA
zorunlu olduğundan demo superadmin ilk girişte 2FA kurulumuna yönlendirilir.

Git Bash'te `vendor/bin/sail` "Unsupported operating system" hatası verir. WSL2 kullanın ya da
`docker compose` komutlarını doğrudan çalıştırın (`MSYS_NO_PATHCONV=1 docker compose up -d`,
`docker compose exec laravel.test php artisan ...`).

### Backend: Docker olmadan

PHP 8.3+ (`pdo_mysql`, `mbstring`, `intl`, `bcmath`, `gd`, `zip`, `fileinfo`) ve MySQL 8 /
MariaDB 10.4+ gerekir. Migration'lar MySQL'e özgü SQL içerdiği için SQLite desteklenmez.

```bash
cd backend
cp .env.example .env   # DB_HOST/DB_PORT/DB_USERNAME/DB_PASSWORD'ü yerel MySQL'e göre düzenleyin
composer install
php artisan key:generate
php artisan migrate --seed
npm ci && npm run build      # panel asset'leri; build yoksa sayfalar "Vite manifest not found" verir
php artisan test             # phpunit.xml, `testing` veritabanını kullanır (önceden oluşturun)
php artisan serve
```

### Widget

```bash
npm ci                         # repo kökünde (npm workspaces)
npm run widget:dev
npm run widget:build           # widget/dist/v1/ (index.html + embed.js)
```

## Kod stili ve CI

```bash
cd backend && ./vendor/bin/pint        # PHP kod stili
npm run lint --workspace=widget        # widget
```

GitHub Actions her push/PR'da Pint, testler ve widget build'ini çalıştırır.
