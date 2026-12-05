<x-mail::message>
# Deneme sürenizin bitmesine {{ $daysLeft }} gün kaldı

Merhaba {{ $companyName }},

{{ $productName }} ücretsiz deneme süreniz **{{ $trialEndsAt->format('d.m.Y H:i') }}** tarihinde sona eriyor.
Bu tarihe kadar bir plan seçmezseniz botlarınız duraklatılır ve ziyaretçilerinize teklif gönderilmez.
Verileriniz silinmez; plan seçtiğiniz anda botlarınız kaldığı yerden çalışmaya devam eder.

<x-mail::button :url="$url">
Plan seç
</x-mail::button>

Deneme süresi bitmeden ödeme yaparsanız kalan deneme günleriniz yanmaz, ilk dönem deneme bitişinden itibaren başlar.

Teşekkürler,<br>
{{ $productName }}
</x-mail::message>
