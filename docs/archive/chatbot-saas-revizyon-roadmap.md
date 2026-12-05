# AI Chatbot Teklif Sistemi — Revizyon Roadmap (v2)

Bu dosya, ilk roadmap tamamlandıktan sonra gelen revizyon taleplerini Claude Code'un uygulayabileceği görevlere böler. Sırayla uygulanmalı çünkü **Görev R1 (mimari değişiklik) diğer bazı görevleri etkiliyor.**

---

## R1 — Ajans Katmanının Kaldırılması: Doğrudan Self-Servis Kayıt + Superadmin

**Bağlam:** Önceki mimaride `Agency → Client → Bot` hiyerarşisi vardı. Artık ajans katmanı kalkıyor: herhangi bir kullanıcı doğrudan kayıt olup kendi botunu oluşturabilecek. Sadece **superadmin** rolündeki kullanıcı(lar) tüm hesapların verisini görebilecek.

**Görev R1.1 — Veritabanı şeması değişikliği**
- [ ] `agencies` tablosunu kaldır (migration ile drop, ya da geçmiş veriye ihtiyaç varsa `accounts` olarak yeniden adlandırıp `clients` tablosunu bu tabloya birebir eşle)
- [ ] `clients` tablosundaki `agency_id` foreign key'ini kaldır
- [ ] `users` tablosundaki role enum'unu güncelle: `agency_admin` ve `client_user` yerine → `superadmin`, `user`
- [ ] `users` tablosuna `client_id` ilişkisini koru (her `user`, kendi `client` kaydına 1-1 bağlı olacak — kayıt olunca otomatik bir `client` kaydı da oluşturulacak)

**Görev R1.2 — Kayıt (register) akışı**
- [ ] Herkese açık `/register` sayfası: kullanıcı kayıt olurken aynı anda kendi `client` kaydı da oluşturulsun (transaction içinde: User + Client + varsayılan bir Bot kaydı birlikte yaratılsın)
- [ ] Kayıt formunda: şirket adı, web sitesi, sektör gibi temel bilgiler ilk kayıt adımında alınsın (onboarding wizard mantığı düşünülebilir, MVP'de tek form yeterli)

**Görev R1.3 — Yetkilendirme (Policy/Scope) güncellemesi**
- [ ] Eski `BelongsToAgency` scope/trait'ini kaldır
- [ ] `BelongsToClient` scope'unu koru: her `user` sadece kendi `client_id`'sine ait veriyi görsün
- [ ] Superadmin için özel bir bypass: Policy sınıflarında `if ($user->isSuperadmin()) return true;` mantığı ekle (global scope'u superadmin için devre dışı bırakan bir yöntem — örn. Eloquent'te `withoutGlobalScope` kullanan ayrı bir superadmin repository/service katmanı)
- [ ] Feature test: normal kullanıcı başka bir kullanıcının verisine erişemesin, superadmin herkesinkine erişebilsin

**Görev R1.4 — Route ve middleware güncellemesi**
- [ ] `/agency/*` route grubunu kaldır
- [ ] `/panel/*` (normal kullanıcı) ve `/superadmin/*` (superadmin) olarak route gruplarını yeniden düzenle
- [ ] Eski "ajans paneli müşteri listesi" ekranını **superadmin paneline** taşı: superadmin tüm kullanıcıları/botları/istatistikleri tek yerden görebilsin

**Görev R1.5 — Seeder güncellemesi**
- [ ] Seeder'lardan Agency ile ilgili kısımları kaldır
- [ ] Bir tane `superadmin` kullanıcısı seed et (test için)
- [ ] Demo kullanıcı + bot verisi seed et

---

## R2 — Dark Tema Kontrast Sorunu

**Bağlam:** Mevcut dark tema border'ları çok kalın ve yüksek kontrastlı, göz yorucu duruyor — "yüksek kontrast erişilebilirlik modu" gibi olmuş.

**Görev R2.1 — Tailwind renk paleti revizyonu**
- [ ] `tailwind.config.js` içindeki dark tema renklerini gözden geçir: border renklerini `border-gray-700`/`border-gray-800` gibi daha yumuşak, düşük kontrastlı tonlara çek (mevcut muhtemelen `border-white`/`border-gray-300` gibi çok açık bir renk kullanıyor, bu yüzden koyu arkaplanda çok belirgin duruyor)
- [ ] Border kalınlıklarını gözden geçir: gereksiz yere `border-2`/`border-4` kullanılan yerleri `border` (1px) olarak sadeleştir
- [ ] Kart, input, buton gibi bileşenlerdeki border kullanımını azalt — border yerine hafif `shadow` veya arkaplan tonu farkıyla (`bg-gray-800` üzerine `bg-gray-900` kart) ayrım yapılabilecek yerleri tespit et

---

## R3 — Dark/Light Tema Toggle

**Görev R3.1 — Tema alt yapısı**
- [ ] Tailwind `darkMode: 'class'` stratejisiyle yapılandır (zaten dark tema varsa muhtemelen bu ayarlı, kontrol et)
- [ ] Kullanıcının tema tercihini saklamak için: `localStorage` (tarayıcı tarafında, panel bir web sitesi olduğu için burada localStorage kullanımı normal ve doğru) + sayfa yüklenirken `<html>` tag'ine `dark` class'ını ekleyen küçük bir inline script (FOUC — flash of unstyled content önlemek için `<head>` içinde en üstte çalışmalı)
- [ ] Navbar'a toggle butonu ekle (güneş/ay ikonu, Alpine.js `x-data` ile state yönetimi)

**Görev R3.2 — Renk paletini iki tema için uyumlu tasarla**
- [ ] Light tema için ayrı, göz yormayan bir palet belirle (arkaplan beyaz yerine `gray-50`, metin `gray-900` yerine `gray-800` gibi ince ayarlar düşünülebilir)
- [ ] Dark tema paletini R2'deki revizyonla birlikte ele al — iki temanın da aynı "marka rengi" (accent color) etrafında tutarlı durmasına dikkat et
- [ ] Chart.js grafiklerinin renklerini de aktif temaya göre dinamik ayarla (chart init edilirken mevcut temayı kontrol edip renk setini ona göre seç)

---

## R4 — Paket Bilgilerinin Detaylandırılması

**Bağlam:** Şu an sadece paket adı giriliyor, bu AI'nın kaliteli teklif üretmesi için yetersiz.

**Görev R4.1 — Yeni `packages` tablosu**
- [ ] Migration: `packages` (id, client_id, name, price, price_type[fixed/starting_from/monthly], description, features JSON, delivery_time, target_audience, created_at)
- [ ] `Client` modeline `hasMany(Package::class)` ilişkisi ekle
- [ ] Eski `clients.packages` (JSON kolon) varsa, veriyi yeni tabloya taşıyan bir migration/seeder script'i yaz (varsa gerçek veri kaybolmasın)

**Görev R4.2 — Panel: Paket yönetim ekranı**
- [ ] Paket CRUD ekranı: ad, fiyat, fiyat tipi, açıklama, özellik listesi (dinamik satır ekleme — "özellik ekle" butonu ile çoklu input), teslim süresi, hedef kitle
- [ ] Formda en az şu alanlar zorunlu olsun: ad, fiyat/fiyat aralığı, açıklama — özellik listesi opsiyonel ama teşvik edilsin

**Görev R4.3 — AI prompt entegrasyonu güncellemesi**
- [ ] `OfferPromptBuilder` servisini güncelle: artık düz metin paket adı yerine, yapılandırılmış paket listesini (ad+fiyat+özellikler) prompt'a JSON/liste formatında enjekte et
- [ ] Bu sayede AI, kullanıcının anket cevaplarına göre "en uygun paketi" isimlendirerek önerebilecek

---

## R5 — Panel Ana Sayfasında Grafikler (Superadmin/Genel Bakış)

**Bağlam:** Eskiden "ajans paneli ana sayfası" deniyordu, artık bu **superadmin ana sayfası** (ve/veya normal kullanıcı paneli ana sayfası) olacak — R1 revizyonuyla birlikte ele alınmalı.

**Görev R5.1 — Superadmin ana sayfa metrikleri**
- [ ] Toplam kullanıcı/hesap sayısı, toplam bot sayısı, toplam session sayısı gibi genel KPI kartları
- [ ] Son 30 gün trend grafiği (Chart.js line chart): günlük yeni session sayısı
- [ ] En aktif 5 hesap tablosu (en çok session alan botlar)
- [ ] Genel dönüşüm oranı (tüm platformda: widget açılma → tamamlama oranı)

**Görev R5.2 — Kullanıcı paneli ana sayfası (normal kullanıcı için)**
- [ ] Kendi hesabına ait özet KPI kartları (bu ayki session, tamamlanma oranı, gönderilen teklif sayısı)
- [ ] Basit bir funnel grafiği (widget açıldı → soru cevaplandı → tamamlandı) — detaylı raporlama zaten ayrı sayfada olacak, burası özet niteliğinde
- [ ] Son 5 teklif/session'ın hızlı listesi

---

## R6 — Bug Fix: Soru Akışı Editöründe Textarea ve Email Input Kaydedilmiyor

**Bağlam:** Soru tipi olarak "serbest metin" (textarea) veya "email" seçilen sorular kaydedilemiyor, buton çalışmıyor.

**Görev R6.1 — Hata tespiti**
- [ ] Tarayıcı console'da JS hatası var mı kontrol et (muhtemelen Alpine.js/form submit event'inde soru tipine göre farklı bir input render edilirken `x-model` binding'i kopuyor olabilir)
- [ ] Form submit edilirken gönderilen request payload'ı (Network tab) incele — `question_text`, `type`, `options` alanları doğru gidiyor mu kontrol et
- [ ] Backend tarafında validation kurallarını kontrol et: `options` alanı `single_choice`/`multi_choice` için `required|array` olabilir ama `text`/`email` tipi için bu alan zorunlu tutulmuş olabilir ve boş geldiği için validation hatası veriyor olabilir (muhtemel kök neden burası)

**Görev R6.2 — Düzeltme**
- [ ] Backend validation'ı soru tipine göre koşullu hale getir: `options` alanı sadece `type` = `single_choice`/`multi_choice` olduğunda zorunlu olsun (`required_if` validation rule kullanılabilir)
- [ ] Frontend'de soru tipi `text`/`email` seçildiğinde options alanının tamamen gizlenip formdan çıkarıldığından (veya boş array olarak gönderildiğinden) emin ol
- [ ] Düzeltme sonrası her 4 soru tipini de (single_choice, multi_choice, text, email) manuel olarak kaydedip test et

---

## Uygulama Sırası Önerisi

1. **R1 önce** — çünkü R4 (packages tablosu → client_id referansı) ve R5 (superadmin/kullanıcı ayrımı) doğrudan R1'deki yeni rol/tablo yapısına bağımlı.
2. **R6 (bug fix)** hemen ardından — küçük ve izole bir düzeltme, kullanıcı deneyimini bozan aktif bir hata olduğu için önceliklendirilebilir, R1 ile paralel de yapılabilir.
3. **R2 + R3 birlikte** — ikisi de tema/CSS katmanı, aynı oturumda ele alınması tutarlılık açısından daha mantıklı.
4. **R4** — R1 tamamlandıktan sonra.
5. **R5** — R1 ve R4 tamamlandıktan sonra (grafiklerin dayandığı veri modeli hazır olmalı).
