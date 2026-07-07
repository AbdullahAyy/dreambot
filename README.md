# AI Chatbot Teklif Sistemi

Ajanslar için: müşteri sitelerine gömülen bir sohbet widget'ı ile ziyaretçilerden bilgi toplayan,
Claude API ile otomatik teklif üreten ve e-posta ile gönderen çok kiracılı (multi-tenant) sistem.

Detaylı plan için bkz. [`roadmap.md`](./roadmap.md).

## Proje yapısı

```
/backend   Laravel — panel (ajans + müşteri) ve API
/widget    React + Vite — müşteri sitelerine gömülen chatbot widget'ı (embed.js)
```

## Mimari özeti

| Katman | Teknoloji |
|---|---|
| Chatbot Widget (embed) | React + Vite, iframe ile izole |
| Panel (Ajans + Müşteri) | Laravel + Blade + Tailwind |
| Backend/API | Laravel |
| Veritabanı | MySQL |
| AI | Claude API (Messages API — Sonnet/Haiku) |
| Queue | Laravel Queue (database driver, sonra Redis) |
| Email | Laravel Mail (SMTP, sonra Resend/SES vs.) |

## Geliştirme ortamı

- **Backend: Docker Desktop (Laravel Sail)** — lokal PHP kurulumuna ihtiyaç yok. Lokal XAMPP (PHP 8.0, başka bir proje için kullanılıyor) buna hiç dokunulmadan yanında çalışabilir; port çakışmasını önlemek için uygulama `8080`, MySQL `3307` portundan yayın yapıyor (XAMPP'ın varsayılan 80/3306'sı boşta kalıyor).
- Container içinde: PHP 8.3, Laravel 13, MySQL 8.4, Mailpit (yerel e-posta test aracı)
- Widget: Node.js 24.x / npm 11.x (lokal, Docker'a ihtiyaç yok) — React 19 + Vite 8 + Tailwind v4

## Kurulum

### Backend (Docker)

```bash
cd backend
# Windows Git Bash'te path dönüşümünü engellemek için MSYS_NO_PATHCONV=1 gerekli.
# WWWUSER/WWWGROUP, container içindeki dosya sahipliğini ana makine kullanıcısıyla eşler.
WWWUSER=1000 WWWGROUP=1000 MSYS_NO_PATHCONV=1 docker compose up -d

# Not: vendor/bin/sail script'i sadece macOS/Linux/WSL2 destekliyor, Git Bash'te
# "Unsupported operating system" hatası verir — bu yüzden docker compose doğrudan kullanılıyor.

docker compose exec laravel.test php artisan migrate
```

Uygulama: http://localhost:8080 · Mailpit arayüzü: http://localhost:8025

### Widget

```bash
cd widget
npm install
npm run dev     # geliştirme sunucusu
npm run build   # tek dosyalık embed bundle (dist/index.html)
```
