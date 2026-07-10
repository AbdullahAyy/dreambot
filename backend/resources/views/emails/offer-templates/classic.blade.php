{{-- Klasik: mevcut varsayılan tasarım (renkli üst bant + sade gövde). --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;">
    <tr>
        <td align="center" style="padding:32px 16px;">
            <table role="presentation" width="100%" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;">
                <tr>
                    <td style="background-color:{{ $accentColor }};padding:24px 32px;">
                        @if ($showMascot && $bot->mascot_image_url)
                            <img src="{{ $bot->mascot_image_url }}" alt="" width="40" height="40" style="border-radius:50%;vertical-align:middle;display:inline-block;">
                        @endif
                        <span style="color:#ffffff;font-size:16px;font-weight:600;vertical-align:middle;margin-left:8px;">
                            {{ $client->company_name }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px 32px 0;color:#1e293b;font-size:18px;font-weight:700;">
                        {{ $heading }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:12px 32px 0;color:#475569;font-size:14px;line-height:1.6;">
                        {{ $intro }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 32px;color:#1e293b;font-size:14px;line-height:1.6;">
                        {!! $offer['body_html'] !!}
                    </td>
                </tr>
                <tr>
                    <td style="padding:0 32px 24px;">
                        <table role="presentation" width="100%" style="background:#f8fafc;border-radius:12px;">
                            <tr>
                                <td style="padding:16px 20px;">
                                    <p style="margin:0 0 4px;color:#64748b;font-size:12px;">Önerilen Paket</p>
                                    <p style="margin:0 0 12px;color:#1e293b;font-size:15px;font-weight:600;">{{ $offer['recommended_package'] }}</p>
                                    <p style="margin:0 0 4px;color:#64748b;font-size:12px;">Fiyat Aralığı</p>
                                    <p style="margin:0;color:{{ $accentColor }};font-size:16px;font-weight:700;">{{ $offer['price_range'] }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:0 32px 28px;">
                        <a href="mailto:{{ $bot->email_reply_to ?: 'info@'.($client->website_url ? parse_url($client->website_url, PHP_URL_HOST) : 'example.com') }}"
                            style="display:inline-block;background-color:{{ $accentColor }};color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 28px;border-radius:10px;">
                            {{ $ctaLabel }}
                        </a>
                    </td>
                </tr>
                @if ($closing)
                    <tr>
                        <td style="padding:0 32px 24px;color:#475569;font-size:13px;line-height:1.6;border-top:1px solid #f1f5f9;padding-top:20px;">
                            {{ $closing }}
                        </td>
                    </tr>
                @endif
                @if ($bot->email_signature)
                    <tr>
                        <td style="padding:0 32px 24px;color:#475569;font-size:13px;line-height:1.6;white-space:pre-line;">
                            {{ $bot->email_signature }}
                        </td>
                    </tr>
                @endif
                @if (! empty($client->social_links))
                    <tr>
                        <td style="padding:0 32px 20px;">
                            @foreach ($client->social_links as $platform => $url)
                                @if ($url)
                                    <a href="{{ $url }}" style="color:#64748b;font-size:12px;text-decoration:none;margin-right:14px;">{{ ucfirst($platform) }}</a>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @endif
                <tr>
                    <td style="padding:16px 32px;background-color:#f8fafc;color:#94a3b8;font-size:12px;">
                        Bu e-posta, {{ $client->company_name }} web sitesindeki chatbot üzerinden paylaştığınız bilgilere dayanarak gönderildi.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
