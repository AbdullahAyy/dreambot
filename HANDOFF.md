# Proje Devretme Notu — Makine Taşıma (2026-07-08)

Bu dosya, şirket bilgisayarından kişisel bilgisayara geçerken bilinmesi/taşınması gereken her şeyi özetler. Kalıcı deploy/işletim detayları için `DEPLOYMENT.md`'ye bakın — burası sadece "neredeyiz, ne oldu, ne taşınmalı" özeti.

## 1. Proje nedir

- **Dreambot**: Ajanslar/işletmeler için müşteri sitelerine gömülen, Claude AI ile otomatik teklif üreten çok kiracılı (multi-tenant) chatbot platformu.
- **Repo**: `github.com/AbdullahAyy/dreambot` (bu repo — kod tarafı tamamen güncel, aşağıdaki commit'e kadar push'landı).
- **Canlı**: `https://chatbot.diyetio.com.tr` (panel + API), `https://cdn.chatbot.diyetio.com.tr` (widget).
- **VDS**: `202.133.91.150`, Ubuntu, SSH kullanıcısı `ubuntu` (root SSH girişi kapalı).
- **Stack**: Laravel 13 / PHP 8.5 (VDS) — backend'de bu makinede lokal PHP 8.0.30 var, proje `^8.3` istiyor, bu yüzden testler/artisan komutları bu makinede **çalışmaz** (aşağıya bakın).

## 2. Bu oturumda yapılanlar (kronolojik)

En son commit: `7b91de8`. Bugünkü commit sırası:

1. `4cb5504` — Superadmin paneline kullanıcı listesi (arama/rol filtresi) + site branding/SEO ayarları (logo, favicon, meta title/description, OG image).
2. `830b291` — **Kritik bug fix**: `layouts/app.blade.php`'de iki farklı `@php` direktif stilinin karışması Blade derlemesini bozup **her panel sayfasını 500'letiyordu** (herkes için, sadece superadmin değil). Ayrıca `SiteSetting::current()` ham Eloquent modelini cache'liyordu — production'da `CACHE_STORE=database` olduğu için PHP `serialize()`'ın NUL byte içeren protected-alan isimleri `cache` tablosunun `utf8mb4` kolonunda bozuluyor, ikinci okumada `__PHP_Incomplete_Class` hatası veriyordu. Düzeltme: ham modeli değil `getAttributes()` dizisini cache'le, `newFromBuilder()` ile geri kur.
3. `5d57d8c` — Aynı cache bug'ının **başka, önceden var olan** bir örneği: `FunnelReportService::topClients()` (superadmin dashboard'daki "en aktif hesaplar" tablosu) aynı sorunu yaşıyordu, aynı desenle düzeltildi.
4. `cccb5a2` — **Google ile Giriş** (Socialite): kullanıcı paneli için (superadmin hariç, callback içinde açık kontrol var), hem kayıt hem giriş. Yeni `google_id` kolonu, yeni `GoogleAuthController`.
5. `7b91de8` — **Superadmin → Entegrasyonlar** sayfası: Google OAuth, SMTP, Claude API bilgileri artık `.env`'i elle düzenlemek yerine panelden girilebiliyor. Gizli alanlar DB'de şifreli (`encrypted` cast), config'e `DynamicSettingsServiceProvider` ile enjekte ediliyor, kaydedince `queue:restart` tetikleniyor.

Ayrıca canlı sunucuda (koda değil, sadece `.env`/DB'ye) şu ayarlar girildi: gerçek Google OAuth Client ID/Secret, gerçek Gmail SMTP bilgileri (kullanıcının kendi Gmail hesabı + uygulama şifresi) — bunlar hem `.env`'de hem artık superadmin panelindeki şifreli DB kaydında duruyor.

### ⚠️ Kritik olay: Production veritabanı silinmesi ve geri yükleme

Bu oturum sırasında izole bir test kopyasında migration doğrularken kullanılan `--env=testing` bayrağı beklendiği gibi çalışmadı (ayrı bir `.env.testing` dosyası yoktu, Laravel sessizce production `.env`'e düştü) ve bir `migrate:fresh` komutu **canlı veritabanının tamamını sildi** (kullanıcılar, müşteriler, botlar, oturumlar, teklifler). `/var/backups/dreambot/db-2026-07-08-135014.sql.gz` (aynı gün saat 13:50'ye ait, sunucudaki tek yedek) üzerinden geri yüklendi. **13:50 ile silinme anı arasında oluşan veri kalıcı olarak kayıp** — eğer o saatler arasında gerçek bir müşteri hareketi olduysa bilinmiyor.

Bu olay sonrası kesin kural: bundan sonra hiçbir zaman prod `.env`'i kopyalanmış bir dizinde çıplak `--env=X` bayrağıyla artisan komutu çalıştırılmayacak; test doğrulaması sadece `php artisan test` (phpunit.xml'in kendi env override mekanizması) ile yapılacak.

## 3. Yeni bilgisayara ne taşınmalı

### a) Kod — zaten GitHub'da, sorun yok
Kişisel bilgisayarda `git clone https://github.com/AbdullahAyy/dreambot.git` yeterli. Hiçbir ek adım gerekmiyor, her şey `7b91de8` commit'ine kadar güncel.

### b) SSH erişimi — GİT/GİTHUB ÜZERİNDEN TAŞINMAYACAK

Sunucuya bağlanan private key (`~/.ssh/dreambot_vds`) **asla git'e girmemeli** — private repo olsa bile (repo yanlışlıkla public olabilir, GitHub ihlali olabilir, ileride bir collaborator eklenebilir) bu dosya sunucunun tamamına root-eşdeğeri erişim veriyor. Bu yüzden GitHub'a pushlamadım.

**Yapmanız gereken**: `~/.ssh/dreambot_vds` (private key) dosyasını bu bilgisayardan kişisel bilgisayarınıza **USB/harici disk veya başka güvenli bir yöntemle** (git/e-posta/bulut senkronizasyonu DEĞİL) kendiniz kopyalayın.

Kişisel bilgisayarda `~/.ssh/config` dosyanıza şu bloğu ekleyin (bu kısım gizli değil, sadece bağlantı tanımı):

```
Host dreambot-vds
    HostName 202.133.91.150
    User ubuntu
    IdentityFile ~/.ssh/dreambot_vds
    StrictHostKeyChecking accept-new
```

Sonra `ssh dreambot-vds` ile bağlanabilirsiniz. (Private key dosyasının izinlerini unutmayın: `chmod 600 ~/.ssh/dreambot_vds`.)

### c) Sunucudaki `.env` — kopyalamanıza gerek YOK

Production `.env` sadece sunucuda yaşıyor (`/var/www/dreambot/backend/.env`), bu makineye hiç indirilmedi, git'e hiç girmedi. Yeni bilgisayardan da SSH ile bağlanıp doğrudan sunucu üzerinde düzenleyebilirsiniz — dosyayı bir yerden bir yere taşımanıza gerek yok.

Artı olarak: Google/SMTP/Claude API bilgileri artık **superadmin panelinden de** (Entegrasyonlar sayfası) görülüp değiştirilebiliyor — sunucuya hiç SSH ile bağlanmadan bu üç entegrasyonu güncelleyebilirsiniz.

### d) Yerel geliştirme ortamı notu

Bu makinede (`PHP 8.0.30`) proje çalışmıyor çünkü `composer.json` `"php": "^8.3"` istiyor — `php artisan`/`composer` komutları `platform_check.php` hatası veriyor. Kişisel bilgisayarınızda PHP 8.3+ kurulu değilse aynı sorunu yaşarsınız. Bu oturumda tüm test/doğrulama işleri VDS üzerinde **izole geçici kopyalar** (`/tmp/dreambot-*`, her seferinde silindi) açılarak yapıldı — kalıcı bir yerel dev ortamı hiç kurulmadı. Kişisel bilgisayarda PHP 8.3+ kurarsanız normal yerel geliştirmeye geçebilirsiniz.

## 4. Bilinen açık konular / TODO

- **Offsite yedek yok**: `/usr/local/bin/dreambot-backup.sh` günlük yedek alıyor ama sadece sunucunun kendi diskine (`/var/backups/dreambot/`, 14 gün rotasyon) — VDS'in kendisi kaybolursa yedekler de gider. Bugünkü DB silinme olayı bunun ne kadar kritik olduğunu gösterdi.
- **Backup zamanlaması tutarsız**: cron dosyası günlük 03:15 diyor ama bulunan tek yedek 13:50'ye aitti — cron'un gerçekten programlandığı gibi çalışıp çalışmadığı doğrulanmadı.
- **Google OAuth consent screen**: "Testing" modunda olabilir — sadece Google Cloud Console'da eklenen test kullanıcıları giriş yapabilir. Gerçek müşterilerin kullanabilmesi için "Publish" adımı (ve muhtemelen bir gizlilik politikası URL'i) tamamlanmalı.
- **Gmail SMTP limiti**: bireysel Gmail hesabı günde ~500 e-posta ile sınırlı — hacim artarsa gerçek bir transactional email sağlayıcısına (Resend vb.) geçilmeli.
- **Google-ile-kayıt UX açığı**: Google üzerinden yeni kayıt olan kullanıcılar `company_name = "Yeni Şirket"` varsayılanıyla başlıyor, bunu panelden değiştirecek bir self-servis ekran yok.
- **Şifre onayı gerektiren akışlar**: sadece Google ile giriş yapmış kullanıcılar (gerçek bir şifre bilmiyorlar) `password.confirm` gibi "mevcut şifreni gir" gerektiren akışlarda kilitlenebilir — henüz dokunulmadı.

## 5. Nasıl devam edilir

- Deploy adımları, sunucu gotcha'ları (OPcache, Tailwind build, dosya sahiplikleri): `DEPLOYMENT.md`.
- Bu proje boyunca biriken mimari/roadmap notları: `roadmap.md`, `chatbot-saas-revizyon-roadmap.md`.
- Yeni bir Claude Code oturumu başlatıldığında bu dosyayı ve `DEPLOYMENT.md`'yi okuması yeterli olmalı — sunucu erişimi (SSH config + private key) yukarıdaki (b) adımıyla kurulduktan sonra kaldığı yerden devam edilebilir.
