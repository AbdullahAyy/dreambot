# Oturum Notu — 2026-07-11 / 2026-07-12

Bu dosya, bu oturumda yapılanların özeti — yarın kaldığımız yerden devam etmek için.

## Bugün tamamlanıp production'a deploy edilenler

### FAZ 10 backlog'unun tamamlanması (roadmap.md'de detaylı notlarla işaretli)
- Teklif Mektubu şablon kartları: düzen ve önizleme thumbnail düzeltmeleri, sonra kullanıcı isteğiyle thumbnail tamamen kaldırıldı.
- Abonelik ekranına geçmiş ödemeler listesi.
- Abonelik pasifse bot da otomatik pasif olsun, tekrar aktif edilemesin.
- UI/UX: bot durumu göstergesi ile tema butonu arasındaki karışıklık giderildi; sidebar daraltma butonu eklendi (birkaç iterasyonda düzeltildi — bkz. aşağıda).
- Superadmin: bot "ban" mekanizması (superadmin pasife alınca kullanıcı kendi kendine açamıyor), Kullanıcılar tablosuna Plan kolonu, Planlar ekranına özellik/yetki matrisi (`Plan::TOGGLEABLE_FEATURES`).
- Tema/Landing: login ve landing page artık sistem (prefers-color-scheme) temasına otomatik uyum sağlıyor; landing fiyatlandırması artık gerçek Plan kayıtlarından geliyor; footer'a "Kayıt Ol" eklendi.
- Raporlama: Oturumlar ve Raporlar ekranlarına PDF/Excel dışa aktarma (`barryvdh/laravel-dompdf` + `phpoffice/phpspreadsheet` — **maatwebsite/excel PHP 8.5 ile uyumsuz çıktığı için kaldırıldı**, doğrudan PhpSpreadsheet kullanılıyor).
- Teklif Mektubu'na "Ayarlar" bölümü: CC e-postası, gönderim bildirimi, AI tonu/ekstra bilgi, bot bazlı özel SMTP.
- 2FA (iki faktörlü kimlik doğrulama): TOTP tabanlı, `pragmarx/google2fa` + `bacon/bacon-qr-code`, hem normal hem Google girişinde devrede, kurtarma kodları var.
- Kapsamlı güvenlik denetimi yapıldı, 2 gerçek bulgu düzeltildi: Google girişinde session fixation (`session()->regenerate()` eksikti), 2FA kurulum onayında rate limit eksikliği.

**Roadmap'te bilinçli olarak beklemede bırakılan 3 madde** (siz "atla" dediniz, kapsamları çok büyük):
- Chat bubble'a özel CSS yazılabilmesi.
- Çeviri sisteminin panelin tamamına (sadece widget değil) yayılması.
- Landing page'in bağımsız bir WordPress temasına dönüştürülmesi.

### FAZ 10 sonrası ek işler (roadmap dışı, bugün ayrıca istenen)
1. **Sidebar daraltma bug'ları** (3 iterasyonda düzeltildi):
   - Buton logo satırından navbar'a taşındı.
   - Daralt modunda profil butonunun arkasındaki kare arka plan kaldırıldı.
   - İkon hiç değişmiyordu (lucide'nin `<i>`→`<svg>` dönüşümü yüzünden) — iki ayrı ikon + class toggle ile düzeltildi.
   - **Asıl kök neden**: `<head>`'deki FOUC-önleme script'i `<html>`'e eklediği `sidebar-collapsed-init` class'ını hiç kaldırmıyordu, genişletme tıklaması bu yüzden görsel olarak işe yaramıyordu — düzeltildi.

2. **Sitedeki tüm özellikleri plan/paket bazlı yetki matrisine bağlama**: `Plan::TOGGLEABLE_FEATURES` 2'den **13 özelliğe** çıkarıldı (widget tema özelleştirme, chat metinleri özelleştirme, teklif mektubu özel HTML, özel SMTP, CC/bildirim, PDF/Excel export, raporlar erişimi, özel paket tanımlama, soru akışında dallanma, özel maskot yükleme + eskiden var olan AI oluşturma ve dosya yükleme sorusu). Her biri ilgili controller'da uygulanıyor, UI'da kilitli bölümler gizleniyor/kilit notuyla değiştiriliyor.
   - **ÖNEMLİ**: `feature_flags` ayarlanmamış bir anahtar için varsayılan `true` — yani mevcut tüm planlarınız şu an otomatik olarak bu 13 özelliğin hepsine sahip. Hangi paketten hangi özelliği çıkarmak istiyorsanız Superadmin → Planlar ekranından ilgili planı açıp checkbox'ları elle işaretlemeniz gerekiyor.

3. **Bug düzeltmesi — site ziyareti şişmesi**: Widget script'i sitenin tüm sayfalarına konursa, ziyaretçi sayfa değiştirdikçe her sayfa "ayrı site ziyareti" sayılıyordu (dedup yoktu), bu da rapordaki açılma oranını yapay olarak düşürüyordu. `embed.js`'e sessionStorage bazlı tekrar-sayım engeli + backend'de `visitor_hash` bazlı 30 dakikalık ikinci savunma katmanı eklendi. Widget CDN'e yeniden build edilip deploy edildi.

### Hesap/veri işlemleri (kod değişikliği değil, production'da doğrudan yapıldı)
- `abdullahya001@gmail.com`: superadminlikten çıkarılıp `user` rolüne düşürüldü, ardından sahipsiz kalmış "Abdullah Ay" client'ına (Dreambot / chatbot.diyetio.com.tr) bağlandı. **Not**: bu client'ın işletme profili/fatura bilgileri tamamlanmamış, abonelik "trialing" durumda — girişte onboarding akışına yönlendirilecek.
- `abdullahya010@gmail.com`: mevcut normal kullanıcı hesabı superadmin'e yükseltildi, şifresi `12345678` yapıldı.

## Yarın için

- Roadmap.md'deki FAZ 10 tamamen bitti (3 bilinçli atlanan madde hariç). Kullanıcıya bu 3 maddeyle ne yapmak istediği sorulabilir (atlamaya devam / kapsamı daraltıp yine de yapmaya çalış / vazgeç).
- Yeni bir FAZ 11 var mı, roadmap.md'ye bakılmalı (kullanıcı yeni madde eklemiş olabilir).
- Superadmin panelinden Planlar ekranına girip hangi paketten hangi özelliğin çıkarılacağına dair matrisi elle doldurmak gerekiyor (aksi halde tüm planlar her şeye sahip görünmeye devam eder).
- `abdullahya001@gmail.com` hesabının onboarding'ini (fatura bilgileri + abonelik) tamamlamak isteyip istemediği kontrol edilebilir.

## Standart çalışma deseni (hatırlatma)
- Değişiklik → lokal Docker'da lint/test (`docker compose exec laravel.test php -l ...`, `php artisan view:cache`) → commit (spesifik dosyalarla, `git add -A` kullanılmıyor) → push → production'da `git pull` + gerekirse `migrate --force` + `optimize:clear` + `config:cache`/`route:cache`/`view:cache` + `systemctl restart php8.5-fpm`. CSS/JS değişikliğinde ayrıca `npm run build` (backend/ ve widget/ ayrı ayrı).
- roadmap.md her tamamlanan maddede `- [x]` + kısa özet notuyla güncelleniyor, ayrı bir commit'le.
