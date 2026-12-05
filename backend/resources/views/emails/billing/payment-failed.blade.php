<x-mail::message>
@if ($final)
# Aboneliğiniz sona erdi

Merhaba {{ $companyName }},

{{ $amount }} ₺ tutarındaki {{ $productName }} abonelik ödemenizi birkaç denemeye rağmen alamadık ve aboneliğiniz iptal edildi.
Botlarınız duraklatıldı; verileriniz silinmedi. Yeniden abone olduğunuzda botlarınız kaldığı yerden çalışmaya devam eder.

<x-mail::button :url="$checkoutUrl">
Yeniden abone ol
</x-mail::button>
@else
# Ödemeniz alınamadı

Merhaba {{ $companyName }},

{{ $amount }} ₺ tutarındaki {{ $productName }} abonelik yenileme ödemenizi kayıtlı kartınızdan alamadık. Botlarınız ödeme alınana kadar duraklatıldı.

@if ($nextRetryAt)
Kartınızı tekrar **{{ $nextRetryAt->format('d.m.Y') }}** tarihinde deneyeceğiz. Beklemek istemiyorsanız kartınızı şimdi güncelleyip ödemeyi hemen tamamlayabilirsiniz.
@endif

<x-mail::button :url="$cardUrl">
Kartımı güncelle
</x-mail::button>
@endif

Teşekkürler,<br>
{{ $productName }}
</x-mail::message>
