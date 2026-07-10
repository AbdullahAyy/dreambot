{{-- Modern: koyu/gradyan üst blok + ortalanmış büyük fiyat kartı, daha canlı bir görünüm. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0f172a;">
    <tr>
        <td align="center" style="padding:40px 16px;">
            <table role="presentation" width="100%" style="max-width:560px;background:#ffffff;border-radius:20px;overflow:hidden;">
                <tr>
                    <td align="center" style="background-color:{{ $accentColor }};padding:36px 32px;">
                        @if ($showMascot && $bot->mascot_image_url)
                            <img src="{{ $bot->mascot_image_url }}" alt="" width="56" height="56" style="border-radius:50%;display:block;margin:0 auto 14px;">
                        @endif
                        <p style="margin:0;color:rgba(255,255,255,0.85);font-size:12px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;">{{ $client->company_name }}</p>
                        <p style="margin:8px 0 0;color:#ffffff;font-size:22px;font-weight:800;">{{ $heading }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px 32px 0;color:#334155;font-size:14px;line-height:1.6;">
                        {{ $intro }}
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:20px 32px 0;">
                        <table role="presentation" width="100%" style="background:linear-gradient(135deg,{{ $accentColor }}1a,{{ $accentColor }}05);border:1px solid {{ $accentColor }}33;border-radius:16px;">
                            <tr>
                                <td align="center" style="padding:20px;">
                                    <p style="margin:0 0 6px;color:#64748b;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;">{{ $offer['recommended_package'] }}</p>
                                    <p style="margin:0;color:{{ $accentColor }};font-size:26px;font-weight:800;">{{ $offer['price_range'] }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 32px 0;color:#1e293b;font-size:14px;line-height:1.7;">
                        {!! $offer['body_html'] !!}
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:28px 32px 8px;">
                        <a href="mailto:{{ $bot->email_reply_to ?: 'info@'.($client->website_url ? parse_url($client->website_url, PHP_URL_HOST) : 'example.com') }}"
                            style="display:inline-block;background-color:{{ $accentColor }};color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;padding:14px 32px;border-radius:999px;">
                            {{ $ctaLabel }} →
                        </a>
                    </td>
                </tr>
                @if ($closing)
                    <tr>
                        <td style="padding:24px 32px 0;color:#475569;font-size:13px;line-height:1.6;text-align:center;">
                            {{ $closing }}
                        </td>
                    </tr>
                @endif
                @if ($bot->email_signature)
                    <tr>
                        <td style="padding:20px 32px 0;color:#475569;font-size:13px;line-height:1.6;white-space:pre-line;text-align:center;">
                            {{ $bot->email_signature }}
                        </td>
                    </tr>
                @endif
                @if (! empty($client->social_links))
                    <tr>
                        <td align="center" style="padding:16px 32px 0;">
                            @foreach ($client->social_links as $platform => $url)
                                @if ($url)
                                    <a href="{{ $url }}" style="color:#64748b;font-size:12px;text-decoration:none;margin:0 8px;">{{ ucfirst($platform) }}</a>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @endif
                <tr>
                    <td align="center" style="padding:24px 32px;color:#94a3b8;font-size:11px;">
                        Bu e-posta, {{ $client->company_name }} web sitesindeki chatbot üzerinden paylaştığınız bilgilere dayanarak gönderildi.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
