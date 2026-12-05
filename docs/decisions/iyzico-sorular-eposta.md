# iyzico destek ekibine e-posta taslağı

> Gönderilecek adres: destek@iyzico.com (webhook imzası ve sandbox soruları için entegrasyon@iyzico.com da bilgiye eklenebilir).
> Köşeli parantezli alanları göndermeden önce doldurun. Kaynak: `docs/decisions/odeme-altyapisi.md` → 9.

---

**Konu:** Tekrarlı ödeme entegrasyonu hakkında teknik sorular – Üye işyeri no: [ÜYE İŞYERİ NO]

Merhaba,

[ŞİRKET ADI] olarak, işletmelere aylık ve yıllık abonelikle sunduğumuz bir SaaS ürününde ödemeleri iyzico ile alıyoruz. Bugünkü yapımızda ilk ödemeyi Checkout Form ile alıyor, kartı Kart Saklama ile kaydediyor ve yenilemeleri kendi sistemimizden saklı kartla tahsil ediyoruz.

Abonelik eklentisini de değerlendirdik ve şimdilik bu yapıyla devam etmeye karar verdik. Entegrasyonu canlıya almadan önce aşağıdaki noktaları netleştirmek istiyoruz. Her sorunun altına neden sorduğumuzu kısaca yazdık.

1. **Abonelik API'sinde başarısız yenileme:** iyzico başarısız yenilemeyi kendiliğinden tekrar deniyor mu; deniyorsa kaç kez ve hangi aralıklarla? Abonelik hangi koşulda `UNPAID`, hangi koşulda `CANCELED` durumuna geçiyor?
   *Neden:* Başarısız ödemelerde müşteriyi bilgilendirme ve hizmeti durdurma kurallarımızı bu davranışa göre kuracağız.

2. **Oransal ücretlendirme:** `upgrade` isteğinde `upgradePeriod=NOW` kullanıldığında kalan süre için oransal hesap yapılıyor mu, yoksa yeni planın tamamı mı tahsil ediliyor? Kalan süre için iade var mı?
   *Neden:* Plan yükselten müşterinin fazladan ücretlendirilmemesi gerekiyor.

3. **Alt plana ve aralık değişikliği:** Daha ucuz bir plana geçiş (downgrade) aynı servisle resmi olarak destekleniyor mu? Aylık plandan yıllık plana (farklı `paymentInterval`) geçiş, kart yeniden istenmeden nasıl yapılabilir?
   *Neden:* Müşterilerimiz planlar ve ödeme dönemleri arasında geçiş yapabiliyor.

4. **Abonelik eklentisi ücreti:** Dokümanda yer alan "ilk 3 ay ücretsiz, sonrasında 199 TL" ücreti aylık mı, yıllık mı? Abonelik tahsilatlarına standart orandan farklı bir komisyon uygulanıyor mu?
   *Neden:* İki yapının maliyetini doğru karşılaştırmak istiyoruz.

5. **Eklentiler arası geçiş:** Abonelik ve Kart Saklama eklentileri aynı anda kullanılamadığına göre, ileride Abonelik eklentisine geçersek mevcut `cardUserKey` / `cardToken` kayıtlarıyla yenileme yapmaya devam edebilir miyiz? Önerdiğiniz geçiş yöntemi nedir?
   *Neden:* Geçiş sırasında mevcut abonelerimizin kartlarını yeniden girmek zorunda kalmasını önlemek istiyoruz.

6. **Kurumsal alıcıda kimlik numarası:** Tüzel kişi alıcılarda `buyer.identityNumber` alanına 10 haneli vergi kimlik numarası (VKN) gönderebilir miyiz? Bu alanda uzunluk veya format kontrolü yapılıyor mu? Değilse yetkili kişinin TCKN'sini mi, örnek (dummy) bir değeri mi önerirsiniz?
   *Neden:* Bugün kurumsal müşterilerde VKN gönderiyoruz ve bunun reddedilmesi ya da fraud kontrollerini olumsuz etkilemesi riskini ortadan kaldırmak istiyoruz.

7. **3DS ve saklı kartla yenileme:** Hesabımızda 3DS zorunluluğu tanımlı mı? İlk ödemeyi 3DS ile alıp sonraki yenilemeleri saklı kartla NON-3D almamızda bir kısıt var mı? Banka kartlarında NON-3D yenilemelerin reddedilmesine karşı önerileriniz nelerdir?
   *Neden:* Yenileme tahsilatlarımızın tamamı NON-3D yapılıyor.

8. **Webhook imzası:** `X-IYZ-SIGNATURE-V3` imza özelliğini canlı ve sandbox hesabımızda aktif edebilir misiniz? `PaymentGroup.SUBSCRIPTION` ile başlatılan Checkout Form ödemeleri için de HPP formatında bildirim gönderiliyor mu?
   *Neden:* Kullanıcı 3DS sonrası pencereyi kapattığında ödemeyi webhook ile tamamlayacağız ve bildirimin gerçekten iyzico'dan geldiğini doğrulamamız gerekiyor.

9. **Abonelik webhook imzasında sıra:** Abonelik bildirimlerinin imzası hesaplanırken alanlar tam olarak hangi sırayla birleştiriliyor? Dokümandaki açıklama "SECRET KEY, merchantId, …" diyor, kod örnekleri ise `merchantId` ile başlıyor.
   *Neden:* İleride Abonelik eklentisine geçersek imza doğrulamasını doğru kurmak istiyoruz.

10. **Fatura:** iyzico, tahsil edilen ödemeler için müşteriye e-Arşiv / e-Fatura kesiyor mu? Kesmiyorsa entegre çalıştığınız veya önerdiğiniz bir e-fatura entegratörü var mı?
    *Neden:* Her başarılı ödemede yasal olarak fatura kesmemiz gerekiyor.

11. **Sandbox'ta Abonelik eklentisi:** Sandbox hesabımızda Abonelik eklentisini değerlendirme amacıyla açabilir misiniz? Sandbox hesabımızın kayıtlı e-posta adresi: [SANDBOX E-POSTA].
    *Neden:* Kararımızı gerçek bir test entegrasyonuyla doğrulamak istiyoruz.

12. **Kart değiştirmede doğrulama tahsilatı:** Müşteri kayıtlı kartını değiştirirken yeni kartı Checkout Form ile 1 TL'lik bir tahsilatla kaydedip bu ödemeyi aynı gün iptal (cancel) ediyoruz. Bu yöntem uygun mu? Tutarsız (0 TL) kart kaydı ya da ön provizyon gibi önerdiğiniz bir yöntem var mı?
    *Neden:* Kart değiştiren müşteriden gereksiz ücret alınmasın ve iptal edilen işlemler hesabımızda sorun yaratmasın istiyoruz.

Yanıtlarınız için şimdiden teşekkür ederiz. Gerekirse bir telefon görüşmesi de planlayabiliriz.

Saygılarımızla,

[AD SOYAD]
[UNVAN] – [ŞİRKET ADI]
[TELEFON]
