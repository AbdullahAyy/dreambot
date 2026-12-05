<x-mail::message>
# Abonelik fiyatınız değişiyor

Merhaba {{ $companyName }},

{{ $productName }} {{ $planName }} planının {{ $periodLabel }} fiyatı **{{ $oldPrice }} ₺** yerine **{{ $newPrice }} ₺** olarak güncellendi.

Mevcut fiyatınız korunuyor. Yeni fiyat **{{ $effectiveAt->format('d.m.Y') }}** tarihindeki yenilemenizden itibaren uygulanacak.
O tarihe kadar planınızı değiştirebilir ya da aboneliğinizi iptal edebilirsiniz.

<x-mail::button :url="$url">
Aboneliğimi görüntüle
</x-mail::button>

Teşekkürler,<br>
{{ $productName }}
</x-mail::message>
