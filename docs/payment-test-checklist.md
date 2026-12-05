# Ödeme test kontrol listesi (staging, iyzico sandbox)

Faz 3 ödeme akışlarının staging'de elle kontrolü. Otomatik testler (`tests/Feature/Billing/`) iyzico'yu
fake ile taklit eder; bu liste gerçek sandbox'la uçtan uca davranışı doğrular. Her sürümden önce
ödeme koduna dokunulduysa baştan sona çalıştırın ve sonuçları PR'a not edin.

Test kartları: iyzico'nun resmi sayfası, https://docs.iyzico.com/ek-bilgiler/test-kartlari
(kontrol tarihi 2026-12-05). Sandbox'ta gerçek kart çalışmaz. Son kullanma tarihi bugünden sonraki
herhangi bir tarih (ör. 12/30), CVC rastgele (ör. 123) olabilir. 3DS ekranında sandbox SMS kodu
iyzico'nun test sayfasında gösterilen koddur.

| Amaç | Kart | Beklenen |
|---|---|---|
| Başarılı (kredi) | 5528790000000008 (Halkbank, Master Card) | Ödeme başarılı |
| Başarılı (banka kartı) | 4766620000000001 (Denizbank, Visa) | Ödeme başarılı |
| Yetersiz bakiye | 4111111111111129 | Not sufficient funds |
| Do not honour | 4129111111111111 | Reddedilir |
| Süresi geçmiş kart | 4125111111111115 | Expired card |
| 3DS başarısız | 4131111111111117 | mdStatus 0 |
| 3DS başlatılamadı | 4151111111111112 | 3dsecure initialize failed |
| İptal/iade edilemeyen | 5406670000000009 | Başarılı ama iptal/iade yapılamaz |

## 0. Hazırlık

- [ ] Staging `.env`: `IYZICO_BASE_URL=https://sandbox-api.iyzipay.com`, sandbox API/secret anahtarları tanımlı (değerleri bu dosyaya yazmayın).
- [ ] iyzico sandbox panelinde bildirim (webhook) URL'i: `https://<staging-alan-adı>/payment/iyzico/webhook`; imza doğrulaması (V3) açık.
- [ ] Kuyruk işçisi (Horizon) çalışıyor: e-postalar `mail` kuyruğunda. E-postaları görmek için staging mail yakalayıcısı (Mailpit vb.) açık.
- [ ] `php artisan schedule:list` çıktısında `subscriptions:charge-due`, `subscriptions:expire-canceled`, `subscriptions:process-trials` var.
- [ ] En az iki aktif plan var (ör. 900 TL ve 1.800 TL aylık, yıllık fiyatları dolu).

## 1. Kayıt ve deneme süresi (K6)

- [ ] Yeni hesapla kayıt ol → profil ekranı açılır. Profili kaydet → doğrudan panel, üstte "Ücretsiz deneme: 14 gün kaldı" şeridi.
- [ ] Veritabanında abonelik `trialing`, `trial_ends_at` = kayıt + 14 gün, kart alanları boş.
- [ ] `trial_ends_at`'i 2 gün sonraya çekip `php artisan subscriptions:process-trials` → "3 gün kaldı" e-postası bir kez gelir; komutu tekrar çalıştırınca ikinci e-posta gelmez.
- [ ] `trial_ends_at`'i 12 saat sonraya çekip komutu çalıştır → "1 gün kaldı" e-postası.
- [ ] `trial_ends_at`'i geçmişe çek → panel plan seçimine yönlendirir. Komuttan sonra abonelik `expired`, botlar `is_active=0`, `paused_at` dolu.

## 2. İlk abonelik

- [ ] Deneme sürerken plan seç, 5528790000000008 ile öde (3DS kodunu gir) → "Ödemeniz alındı, aboneliğiniz aktif". Dönem bitişi = deneme bitişi + 1 ay.
- [ ] `payment_checkouts` satırı `succeeded`, `completed_via=callback`. Birkaç saniye sonra gelen webhook yeni ödeme kaydı oluşturmaz (log: `iyzico webhook işlendi ... already_processed`).
- [ ] Deneme süresi bitmiş (`expired`) hesapla öde → botlar yeniden açılır; superadmin'in banladığı bot kapalı kalır.
- [ ] 4111111111111129 ile öde → "Ödeme başarısız oldu" mesajı, abonelik değişmez, `subscription_payments`'ta `failed` kaydı.
- [ ] 4131111111111117 (3DS başarısız) ve 4151111111111112 ile dene → ödeme alınmaz, abonelik değişmez.

## 3. Pencereyi kapatma (webhook ile tamamlanma)

- [ ] Plan seç, kart bilgisini gir, 3DS kodunu girip onayladıktan hemen sonra ödeme penceresini/sekmeyi kapat.
- [ ] Bir dakika içinde webhook gelir: abonelik `active`, `payment_checkouts.completed_via=webhook`.
- [ ] Paneli yeniden aç → abonelik aktif görünür, ikinci kez ödeme istenmez.
- [ ] Aynı callback URL'ini tarayıcı geçmişinden tekrar aç → "Bu ödeme zaten işlendi", dönem uzamaz.

## 4. Webhook imzası

- [ ] Webhook'a imzasız ya da yanlış imzalı bir POST at (`curl`) → 401, log'da "geçersiz imza".
- [ ] iyzico panelindeki gerçek bildirimler 200 ile yanıtlanıyor (sandbox panelinde bildirim geçmişi).

## 5. Yenileme ve fiyat kilidi (B6)

- [ ] Aktif aboneliğin `current_period_ends_at`'ini geçmişe çek, `php artisan subscriptions:charge-due` → saklı karttan abonelikteki `price` kadar tahsilat, dönem bir aralık ileri.
- [ ] Komutu tekrar çalıştır → ikinci tahsilat yok.
- [ ] Superadmin'den planın aylık fiyatını artır → aboneye "fiyatınız değişiyor" e-postası; e-postadaki tarih bildirimden en az 30 gün sonraki ilk yenileme. Abonelik sayfasında bilgi notu görünür.
- [ ] Bildirimden <30 gün sonraki yenileme eski fiyattan, ≥30 gün sonraki ilk yenileme yeni fiyattan tahsil edilir (`current_period_ends_at` ve saat ilerletilerek).

## 6. Plan değişikliği (B5)

- [ ] Aktif aylık abonede "Plan Değiştir" → üst plan: önizlemede kalan süre mahsubu ve bugün çekilecek tutar `docs/architecture.md`'deki formülle uyuşur. Onayla → tahsilat 3DS'siz saklı karttan, yeni dönem bugünden başlar.
- [ ] Aylık → yıllık (aynı plan): upgrade gibi hemen uygulanır.
- [ ] Alt plana ya da yıllık → aylık: bugün tahsilat yok, abonelik sayfasında "… tarihinde … planına geçilecek" notu; "Vazgeç" ile iptal edilebilir. Dönem sonunda (komutla) yeni planın fiyatı tahsil edilir.
- [ ] Upgrade sırasında kart reddi: sandbox'ta saklı kartı reddettirmek mümkün değilse otomatik teste güvenin (`PlanChangeTest::test_failed_upgrade_charge_leaves_the_subscription_unchanged`).

## 7. Dunning (B7)

- [ ] Saklı kartı yetersiz bakiye kartıyla değiştir (kart güncelleme ekranı, 4111111111111129 kayıt aşamasında reddedilirse doğrudan DB'de `card_token`'ı geçersiz bir değere çekin) ve dönem sonunu geçmişe al.
- [ ] `subscriptions:charge-due` → abonelik `past_due`, botlar duraklar, kart güncelleme linkli e-posta gelir, panel kart güncelleme ekranına yönlendirir.
- [ ] Saati 1, 3 ve 7 gün ileri alarak (ya da `next_retry_at`'i geçmişe çekerek) komutu çalıştır → her denemede e-posta; 3. tekrar denemeden sonra abonelik `canceled`, son e-posta "aboneliğiniz sona erdi".
- [ ] Ayrı bir hesapla: `past_due` iken kart güncelleme ekranından 5528790000000008 ile öde → abonelik `active`, botlar açılır, planlı tekrar deneme yapılmaz.

## 8. Kart güncelleme

- [ ] Aktif abonede "Kartı Güncelle" → 1 TL'lik iyzico sayfası, 4766620000000001 ile onayla → "Kartınız güncellendi", abonelikte son 4 hane değişir, ödeme geçmişinde 1 TL "İade edildi".
- [ ] iyzico sandbox panelinde 1 TL'lik işlemin iptal edildiğini doğrula.
- [ ] 5406670000000009 ile kart güncelle → kart yine güncellenir; iptal başarısız olduğu için log'da "Kart doğrulama tahsilatı iptal edilemedi" (error) görünür.

## 9. İptal

- [ ] Aktif abonede iptal formu (nedenli ve nedensiz) → `cancel_scheduled`, `cancellation_reason` dolu; "İptali geri al" görünür.
- [ ] İptali geri al → `active`, yenileme normal sürer.
- [ ] Dönem sonunu geçmişe çek, `subscriptions:expire-canceled` → `canceled`, botlar duraklar, tahsilat yapılmaz.

## 10. Log kontrolü

- [ ] Hiçbir adımda beklenmedik `CRITICAL` log yok. Varsa: `iyzico_payment_id` ve `conversation_id` ile iyzico panelinden işlemi bulup elle eşleştirin.
