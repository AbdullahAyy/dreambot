# Karar: Faz 3 ödeme altyapısı (iyzico Abonelik API'si mi, mevcut yapının düzeltilmesi mi?)

- **Durum:** **Seçenek B – onaylandı (2026-12-05).** iyzico'ya sorulacak sorular: `docs/decisions/iyzico-sorular-eposta.md`.
- **Tarih:** 2026-12-05
- **İlgili:** `yol-haritasi.md` Faz 0 / K3, Faz 3.1–3.5
- **Kaynaklar:** iyzico resmi dokümantasyonu (docs.iyzico.com), 2026-12-05'te okundu. Her iddianın yanında kaynak linki var. Resmi kaynakta bulunamayan noktalar **"belgede yok"** diye işaretlendi ve sondaki soru listesine taşındı.

## 1. Seçenekler

**Seçenek A: iyzico Abonelik API'si.**
- Ürün ve ödeme planı iyzico'da tanımlanıyor; yenilemeyi iyzico kendisi tahsil ediyor.
- Kart iyzico'nun abonelik kasasında duruyor. Olaylar webhook ile bize bildiriliyor.
- Uç noktalar `/v2/subscription/*` altında. Kaynak: [Abonelik İşlemleri](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/abonelik-islemleri), [Ödeme Planı](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/odeme-plani).

**Seçenek B: Mevcut yapının düzeltilmesi.**
- Bugünkü düzen korunuyor:
  - ilk ödeme Checkout Form ile alınıyor (`PaymentGroup::SUBSCRIPTION`),
  - kart Kart Saklama ile kaydediliyor (`cardUserKey` / `cardToken`),
  - yenilemeyi kendi zamanlanmış komutumuz yapıyor (`subscriptions:charge-due`, NON-3D `CreatePaymentRequest`).
- Faz 3'teki eksikler (durum makinesi, webhook, dunning, oransal ücret vb.) kendi kodumuzda tamamlanıyor.
- iyzico bu kullanımı açıkça öneriyor: "Saklı kartlarla tekrarlı ödeme almak için kendi altyapınızda bir abonelik yapısı kurabilirsiniz." Kaynak: [SSS: Abonelik ve Kart Saklama](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama).

## 2. Kararı belirleyen kısıtlar

Bu dört nokta seçimi tek başına etkileyecek kadar önemli:

1. **Abonelik API'sinde 3DS yok.** İlk işlem dahil bütün abonelik işlemleri NON-3DS yapılıyor. Hesapta 3DS zorunluluğu varsa abonelik istekleri hata alıyor. Kaynak: [SSS](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama).
   - Kart Saklama'da ise ilk işlem 3DS, sonrakiler NON-3DS olabiliyor.
   - Banka kartlarında genellikle 3DS zorunlu olduğundan iyzico ilk ödemeyi 3DS ile almayı öneriyor (aynı sayfa).
2. **İki eklenti aynı anda kullanılamıyor.** "Abonelik ve kart saklama eklentileri birbirinden bağımsız çalışır ve aynı anda kullanılamaz." Kaynak: [Abonelik](https://docs.iyzico.com/urunler/abonelik), [SSS](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama).
   - Yani A'ya geçiş kademeli olamaz, bir gün belirlenip tek seferde yapılması gerekir.
3. **Kayıtlı kartlar taşınamıyor.** "Kart saklama ile kaydedilen kartlar abonelik ürününde kullanılamaz." Kaynak: [SSS](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama). A'da her abonenin kartını yeniden girmesi gerekir.
4. **Ödeme planının fiyatı değiştirilemiyor.** Plan güncellemesinde yalnızca `name` ve `trialPeriodDays` değişebiliyor. Kaynak: [Ödeme Planı Güncelleme](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/odeme-plani).

## 3. Sorun bazında karşılaştırma (Faz 3.1)

### B3: Deneme süresi (K6: 14 gün, kart istenmeden)

| | A: Abonelik API'si | B: Mevcut yapı |
|---|---|---|
| Nasıl | Planda `trialPeriodDays` var. Ama "her abonelik bir kart bilgisi gerektirir"; deneme süreli planda başlatma anında yalnızca kart doğrulanıyor ([Abonelik İşlemleri](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/abonelik-islemleri), [Ödeme Planı](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/odeme-plani)). **Kartsız deneme iyzico tarafında mümkün değil.** | Deneme tamamen bizde: `trialing` durumu, `trial_ends_at`, hatırlatma e-postaları, süre bitince "plan seç" ekranı. iyzico'ya hiç gitmiyor. |
| Sonuç | K6 korunacaksa deneme yine bizim kodumuzda olacak. iyzico aboneliği deneme bitip kart girilince başlar. İki seçenekte iş aynı. | — |

### B4: Webhook (3DS sonrası pencere kapanırsa)

| | A | B |
|---|---|---|
| Nasıl | Yalnızca `subscription.order.success` ve `subscription.order.failure` olayları var. İmza `X-IYZ-SIGNATURE-V3` (HMAC-SHA256, secret key ile). İlk işlemin bildirimi "İşyeri Bildirimleri" URL'sine, sonraki tahsilatlarınki "Abonelik Bildirimleri" URL'sine gidiyor. 2xx dönülmezse 15 dakikada bir, 3 kez daha gönderiliyor ([Webhook](https://docs.iyzico.com/ek-servisler/webhook), [SSS: Webhook](https://docs.iyzico.com/sss/webhook)). | Checkout Form için de webhook var (HPP formatı, aynı V3 imza): ödeme tamamlanınca callback gelmese bile bildirim düşüyor ([Webhook](https://docs.iyzico.com/ek-servisler/webhook)). Callback ve webhook aynı idempotent işleyiciye bağlanır; bunun temeli (B8, `conversation_id` unique) Faz 1.4'te atıldı. |
| Ortak | İki seçenekte de imza özelliği hesapta varsayılan olarak kapalı; açılması entegrasyon@iyzico.com'dan isteniyor ([Webhook](https://docs.iyzico.com/ek-servisler/webhook)). iyzico bildirimden sonra durumun API'den ayrıca sorgulanmasını öneriyor. | |

### B5: Plan değişikliği ve oransal ücret

| | A | B |
|---|---|---|
| Nasıl | `upgrade` ucunda `upgradePeriod` = `NOW` (hemen uygulanır, **yeni tutar anında tahsil edilir**) veya `NEXT_PERIOD`; ayrıca `resetRecurrenceCount` ve `useTrial` var. Yeni plan **aynı üründen** olmalı ve ödeme aralığı **aynı** kalmalı ([Abonelik İşlemleri](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/abonelik-islemleri), [SSS](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama)). | Oransal hesap bizde: kalan günlerin değeri yeni plandan düşülür, fark tek seferlik NON-3D tahsilatla alınır. Downgrade dönem sonuna planlanır. Aylık ↔ yıllık geçiş de aynı mantıkla yapılır. |
| Eksikler | **Oransal ücret: belgede yok.** "Anında yeni tutar" ifadesi oransal hesap yapılmadığını düşündürüyor. **Downgrade: belgede yok** (ayrı bir uç yok). **Aylık ↔ yıllık geçiş upgrade ile yapılamıyor**, iptal edip yeniden başlatmak gerekiyor; o da büyük ihtimalle kartın yeniden girilmesi demek. | Hesap ve testler tamamen bize ait. |

### B6: Fiyat değişikliği

| | A | B |
|---|---|---|
| Nasıl | Plan fiyatı değişmiyor. Yeni fiyat için yeni plan açılıp her abonelik `upgrade` (`NEXT_PERIOD`) ile o plana geçiriliyor ([SSS](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama)). Eski plan, üzerinde aktif abonelik kaldıkça silinemiyor ([Ödeme Planı](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/odeme-plani)). | Abone olunduğu andaki fiyat abonelikte saklanır (`subscriptions.price` alanı zaten var, yenilemede `priceFor` yerine bu kullanılır). Yeni fiyat, bildirimden X gün sonra uygulanır. |
| Değerlendirme | "Mevcut aboneyi eski fiyatta tutmak" A'da kendiliğinden sağlanıyor. Bilinçli bir fiyat artışı ise abone başına bir API çağrısı ve iki tarafın senkronu demek. | Tek tablo, tek komut. |

### B7: Başarısız tahsilat (dunning)

| | A | B |
|---|---|---|
| Nasıl | Durumlar: `ACTIVE`, `PENDING`, `UNPAID`, `UPGRADED`, `CANCELED`, `EXPIRED`. Elle tekrar deneme için `retry` ucu var; başarısız ödemeden sonra **en fazla 160 gün** içinde kullanılabiliyor. Kart güncelleme yalnızca iyzico ödeme formuyla, 1 TL çekim ve iadeyle yapılıyor ([Abonelik İşlemleri](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/abonelik-islemleri)). | Planlanan akış: gün 1, 3 ve 7'de tekrar deneme; her başarısızlıkta kart güncelleme linkli e-posta; 3. denemeden sonra `canceled`. Başarılı ödemede botlar yeniden aktif. Kart güncelleme `registerCard=1` ile yeni bir Checkout Form üzerinden. |
| Eksikler | **iyzico'nun kendiliğinden tekrar deneyip denemediği, kaç kez ve hangi aralıkla: belgede yok.** Müşteriye bildirim göndermiyor; e-postalar ve bot durdurma yine bizim işimiz. | Tamamen bizde. |

### B9: Fatura (e-Arşiv / e-Fatura)

- **İki seçenekte de aynı.** iyzico'nun abonelik tahsilatları için müşteriye e-Arşiv/e-Fatura kestiğine dair resmi kaynakta bilgi yok. Fiyatlandırma sayfası yalnızca iyzico'nun üye işyerine kestiği komisyon faturalarından söz ediyor ([Fiyatlandırma](https://www.iyzico.com/fiyatlandirma)).
- Faz 3.4'teki entegratör (Paraşüt, Logo, Uyumsoft vb.) iki seçenekte de gerekli. Tetikleyici "başarılı ödeme" olayı: A'da webhook, B'de bizim ödeme kaydımız.

## 4. Abonelik API'sinin gereksinimleri

- **Aktivasyon:** Ayrıca gerekiyor. Canlı hesapta panelin **Eklentiler** sayfasından satın alınıyor; görünmüyorsa destek@iyzico.com'a yazılıyor ([Abonelik Entegrasyonu](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu), [SSS](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama)). Kart Saklama eklentisiyle aynı anda çalışmıyor (bkz. §2).
- **Ücret:** "Abonelik yönetimi kullanımı ücretlidir. İlk 3 ay ücretsiz, sonrasında 199TL" ([Abonelik](https://docs.iyzico.com/urunler/abonelik)). **Aylık mı yıllık mı: belgede yok.**
- **Komisyon:** Genel liste oranı [Fiyatlandırma](https://www.iyzico.com/fiyatlandirma) sayfasında. **Aboneliğe özel bir komisyon farkı: belgede yok.**
- **Sandbox:** Destekleniyor. Sandbox hesabında kayıtlı e-posta iletilince açılıyor ([SSS](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama), [Abonelik Entegrasyonu](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu)).
- **Diğer kısıtlar:**
  - müşteri telefonu **+90** ile başlamak zorunda ([SSS](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama));
  - pazaryeri hesabında kullanılamıyor (aynı sayfa);
  - para birimleri TRY, USD, EUR; yabancı para biriminde yalnızca yabancı kart kullanılabiliyor;
  - `paymentInterval` DAILY / WEEKLY / MONTHLY / YEARLY ([Ödeme Planı](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/odeme-plani)).
- **SDK:** `iyzico/iyzipay-php` (projede `^2.0`) abonelik örnekleri içeriyor: [subscription-samples](https://github.com/iyzico/iyzipay-php/tree/master/samples/subscription-samples).

## 5. Kurumsal müşteride `identityNumber`

**Resmi kaynakta yazanlar:**
- Abonelik müşterisinde `identityNumber` zorunlu ve "TCKN bilgisi" olarak tanımlı ([Abonelik İşlemleri](https://docs.iyzico.com/urunler/abonelik/abonelik-entegrasyonu/abonelik-islemleri)).
- Ödeme isteklerinde: "yasal prosedürler gereği zorunludur ve fraud kontrollerinde de kullanılır. Bu bilgiyi müşterilerinizden almıyorsanız örnek (dummy) bir değer gönderebilirsiniz" ([SSS: Ödeme Alma](https://docs.iyzico.com/sss/odeme-alma)).
- Abonelik SSS'si de "TCKN zorunludur, ancak dummy değer gönderilebilir" diyor ([SSS](https://docs.iyzico.com/sss/abonelik-ve-kart-saklama)).

**Belgede olmayanlar:** Kurumsal müşteride VKN gönderilip gönderilemeyeceği ve alanda uzunluk/format doğrulaması yapılıp yapılmadığı.

**Bugünkü durum:** `IyzicoClient::buyerFor`, kurumsal müşteride `clients.tax_number` alanındaki VKN'yi (10 hane) gönderiyor (Faz 1.4 / B2 kararı). Alan "TCKN (11 hane)" olarak tanımlı olduğundan bu değer reddedilebilir.

**Öneri:**
1. iyzico'ya sorulacak (soru 6) ve sandbox'ta 10 haneli VKN ile denenecek.
2. Reddedilirse, belgenin açıkça izin verdiği yol: kurumsal müşteride ya hesap yetkilisinin TCKN'si (onboarding'e opsiyonel alan) ya da dummy değer.
3. Cevap gelene kadar kod değişmiyor. Bu, `yol-haritasi.md` Faz 3.5'teki doğrulama maddesi.

## 6. Mevcut abonelerin taşınması

- `yol-haritasi.md`'ye göre ürün henüz yayında değil ve gerçek müşteri verisi yok. Prod veritabanı incelenmedi; kod yazılmadan önce aktif `subscriptions` kaydı olup olmadığı kontrol edilmeli.
- **A'da:** Kayıtlı kartlar taşınamıyor (§2/3) ve iki eklenti aynı anda kullanılamıyor (§2/2). Varsa her aboneden kart yeniden istenir: geçiş gününde abonelik `past_due` benzeri bir duruma alınır ve "kartınızı yeniden girin" akışı açılır. Bu, gelir kaybı ve terk riski taşır. Abone yoksa taşıma yok, yalnızca eklenti değişimi var.
- **B'de:** Taşıma yok. Yeni alanlar (ör. `trial_ends_at`, `cancel_scheduled`, saklanan fiyat) migration ile mevcut kayıtlara varsayılan değerlerle eklenir.

## 7. İş büyüklüğü ve riskler

Tahminler tek geliştirici için kaba gün aralıkları; Faz 3.5'teki senaryo testleri dahil.

| | A: Abonelik API'si | B: Mevcut yapının düzeltilmesi |
|---|---|---|
| **Yapılacaklar** | `IyzicoClient`'ın abonelik uçlarına yeniden yazılması; ürün/plan senkronu (plan fiyatı değişince yeni plan + upgrade); abonelik checkout'u; iki webhook URL'si ve V3 imza; kart güncelleme formu; upgrade/iptal; iyzico durumlarının bizim durum makinemize eşlenmesi; deneme süresi, dunning e-postaları, oransal ücret, downgrade ve aylık ↔ yıllık geçiş için yine kendi kodumuz | Durum makinesi ve tek servis sınıfı (3.2); saklanan fiyat (B6); deneme süresi (B3); Checkout Form webhook'u + idempotent işleyici (B4); oransal upgrade / dönem sonu downgrade (B5); dunning + kart güncelleme (B7); `IyzicoClient` interface ve fake (3.5) |
| **Tahmin** | ~15–22 gün | ~10–15 gün |
| **Riskler** | 3DS'siz ilk ödeme: banka kartlarında red ve chargeback riski, hesapta 3DS zorunluluğu varsa kaldırılması gerekiyor. Belgede olmayan davranışlar (otomatik tekrar deneme, oransal ücret, downgrade) entegrasyon sırasında sürpriz çıkarabilir. Durum iki sistemde tutulduğu için senkron hataları olabilir. İki eklenti birlikte kullanılamadığından geri dönüş yolu zor. 199 TL ek ücret. Aylık ↔ yıllık geçişte kartın yeniden girilmesi. | Yenileme zamanlaması ve çift tahsilat riski bizde. Bu kısmen B8, ödeme kaydının önce yazılması ve `alreadyPaid` kontrolüyle çözüldü; Faz 3.5'teki senaryo testleriyle kapatılmalı. Kart son kullanma tarihi ve bankanın NON-3D yenilemeyi reddetmesi gibi durumlar dunning'e düşer. Daha çok kendi kodumuz, daha çok test. |
| **Kazanç** | Yenileme zamanlaması ve kart kasası iyzico'da; bir zamanlanmış komut eksilir. | Mevcut ve test edilmiş kod (B1, B2, B8) korunur. İlk ödeme 3DS. Oransal ücret, downgrade ve aralık değişimi tam kontrolde. Ek eklenti ücreti yok. |

## 8. Öneri: **Seçenek B, mevcut yapının düzeltilmesi.** (Onaylandı: 2026-12-05)

Gerekçe:
1. **A, iş mantığının çoğunu bizden almıyor.** Kartsız deneme (K6), oransal ücret, downgrade, aylık ↔ yıllık geçiş, müşteri bildirimleri ve fatura A'da da bizim kodumuzda kalıyor (§3). A'nın gerçekten üstlendiği iş yalnızca yenileme tahsilatının zamanlaması; bu da bizde zaten çalışıyor ve Faz 1.4'te sağlamlaştırıldı.
2. **3DS kaybı somut bir risk.** iyzico'nun kendi önerisi, ilk ödemenin 3DS ile alınması (§2/1).
3. **Geri dönüşü zor.** İki eklenti birlikte çalışmadığı ve kartlar taşınamadığı için A'ya geçiş tek yönlü bir kapı (§2/2–3).
4. **Belgede olmayan noktalar A tarafında yoğunlaşıyor:** otomatik tekrar deneme, oransal ücret, downgrade, ücretin periyodu. B'de bu belirsizliklerin hiçbiri kritik yolda değil.

**Bu öneriyi değiştirebilecek cevaplar:** iyzico A'nın oransal ücreti ve downgrade'i desteklediğini, otomatik dunning yaptığını ve bizim hesap için 3DS'siz işlemin sorun olmadığını teyit ederse, karşılaştırma yeniden yapılmalı.

**B seçilirse uygulama sırası:**
1. `IyzicoClient` interface'i ve fake (3.5).
2. Durum makinesi servisi (3.2).
3. Saklanan fiyat (B6).
4. Webhook + idempotent işleyici (B4).
5. Deneme süresi (B3).
6. Dunning + kart güncelleme (B7).
7. Plan değişikliği (B5).
8. Fatura entegratörü (3.4, ayrı karar).

## 9. iyzico'ya sorulacak sorular

1. Abonelik API'sinde başarısız yenilemeyi iyzico kendiliğinden tekrar deniyor mu? Kaç kez, hangi aralıkla? Abonelik hangi koşulda `UNPAID`, hangi koşulda `CANCELED` oluyor?
2. `upgrade` + `upgradePeriod=NOW` oransal (prorata) hesap yapıyor mu, yoksa yeni planın tamamını mı tahsil ediyor? Kalan süre için iade var mı?
3. Daha ucuz plana geçiş (downgrade) aynı uçla resmi olarak destekleniyor mu? Aylık ↔ yıllık geçiş (farklı `paymentInterval`) kart yeniden istenmeden nasıl yapılabilir?
4. Abonelik eklentisinin "ilk 3 ay ücretsiz, sonrasında 199 TL" ücreti aylık mı yıllık mı? Abonelik tahsilatlarında standart orandan farklı bir komisyon var mı?
5. Abonelik ve Kart Saklama eklentileri aynı anda kullanılamıyorsa, Kart Saklama'dan Abonelik'e geçişte mevcut `cardUserKey` / `cardToken` ile yenileme yapmaya devam edebilir miyiz? Önerdiğiniz geçiş yöntemi nedir?
6. Kurumsal (tüzel kişi) alıcıda `buyer.identityNumber` alanına 10 haneli VKN gönderebilir miyiz? Alanda uzunluk/format kontrolü var mı? Yoksa yetkili kişinin TCKN'sini mi, dummy değer mi önerirsiniz?
7. Hesabımızda 3DS zorunluluğu var mı? Kart Saklama ile ilk ödemeyi 3DS, yenilemeleri NON-3D almamızda bir kısıt var mı? Banka kartlarında NON-3D yenileme red oranı hakkında öneriniz nedir?
8. Webhook imza özelliğini (`X-IYZ-SIGNATURE-V3`) canlı ve sandbox hesabımızda açabilir misiniz? Checkout Form (HPP) bildirimleri `PaymentGroup::SUBSCRIPTION` ile alınan ödemeler için de geliyor mu?
9. Abonelik webhook imzasında birleştirme sırası tam olarak nedir? Belgedeki düz metin "SECRET KEY, merchantId, …" diyor, kod örnekleri merchantId'yi başa koyuyor.
10. iyzico, tahsilatlar için müşteriye e-Arşiv/e-Fatura kesiyor mu, ya da entegre çalıştığınız/önerdiğiniz bir e-fatura entegratörü var mı?
11. Sandbox'ta Abonelik eklentisini değerlendirme için açabilir misiniz (karşılaştırma testi yapmak istiyoruz)?
12. Kart değiştirmede 1 TL doğrulama tahsilatı alıp aynı gün iptal etmek uygun mu, önerdiğiniz başka bir yöntem var mı? (Faz 3b'de eklendi.)
