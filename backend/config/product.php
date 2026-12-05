<?php

/*
|--------------------------------------------------------------------------
| Ürün kimliği
|--------------------------------------------------------------------------
|
| Ürün adı henüz kesinleşmedi (yol-haritasi.md, K1). Kullanıcıya görünen
| bütün ürün adı ve e-posta adresleri buradan okunur; ad değiştiğinde
| yalnızca PRODUCT_NAME (ve gerekirse e-posta adresleri) güncellenir.
| config('app.name') da aynı değeri kullanır (bkz. config/app.php).
|
| Superadmin → Site Ayarları'ndaki "site_name" doluysa panel/landing'de
| o gösterilir; buradaki değer onun varsayılanıdır.
|
*/

return [

    'name' => env('PRODUCT_NAME', env('APP_NAME', 'NV Agent')),

    // Landing'deki iletişim adresi.
    'support_email' => env('PRODUCT_SUPPORT_EMAIL', 'merhaba@dreambot.app'),

    // Faturalama/ödeme sağlayıcısına gönderilen yedek adres (kullanıcının
    // kendi e-postası her zaman önceliklidir).
    'billing_email' => env('PRODUCT_BILLING_EMAIL', 'billing@nvagent.app'),

];
