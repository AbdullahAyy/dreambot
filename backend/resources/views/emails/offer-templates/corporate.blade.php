{{-- Kurumsal: resmi mektup görünümü, az renk, tarih/başlık bloklu sade düzen. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;">
    <tr>
        <td align="center" style="padding:32px 16px;">
            <table role="presentation" width="100%" style="max-width:600px;background:#ffffff;border:1px solid #e2e8f0;">
                <tr>
                    <td style="border-bottom:3px solid {{ $accentColor }};padding:24px 40px;">
                        <table role="presentation" width="100%">
                            <tr>
                                <td>
                                    @if ($showMascot && $bot->mascot_image_url)
                                        <img src="{{ $bot->mascot_image_url }}" alt="" width="32" height="32" style="border-radius:6px;vertical-align:middle;display:inline-block;margin-right:8px;">
                                    @endif
                                    <span style="color:#1e293b;font-size:15px;font-weight:700;vertical-align:middle;">{{ $client->company_name }}</span>
                                </td>
                                <td align="right" style="color:#64748b;font-size:12px;">
                                    {{ now()->format('d.m.Y') }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px 40px 0;color:#0f172a;font-size:17px;font-weight:700;">
                        {{ $heading }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:14px 40px 0;color:#334155;font-size:13.5px;line-height:1.7;">
                        {{ $intro }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 40px;color:#1e293b;font-size:13.5px;line-height:1.7;">
                        {!! $offer['body_html'] !!}
                    </td>
                </tr>
                <tr>
                    <td style="padding:0 40px 24px;">
                        <table role="presentation" width="100%" style="border:1px solid #e2e8f0;">
                            <tr>
                                <td style="padding:14px 18px;border-bottom:1px solid #e2e8f0;color:#64748b;font-size:12px;width:50%;">Önerilen Paket</td>
                                <td style="padding:14px 18px;border-bottom:1px solid #e2e8f0;color:#0f172a;font-size:13px;font-weight:600;text-align:right;">{{ $offer['recommended_package'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding:14px 18px;color:#64748b;font-size:12px;">Fiyat Aralığı</td>
                                <td style="padding:14px 18px;color:{{ $accentColor }};font-size:13px;font-weight:700;text-align:right;">{{ $offer['price_range'] }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:0 40px 28px;">
                        <a href="mailto:{{ $bot->email_reply_to ?: 'info@'.($client->website_url ? parse_url($client->website_url, PHP_URL_HOST) : 'example.com') }}"
                            style="display:inline-block;border:1.5px solid {{ $accentColor }};color:{{ $accentColor }};text-decoration:none;font-size:13px;font-weight:600;padding:10px 24px;">
                            {{ $ctaLabel }}
                        </a>
                    </td>
                </tr>
                @if ($closing)
                    <tr>
                        <td style="padding:0 40px 24px;color:#334155;font-size:13px;line-height:1.7;border-top:1px solid #f1f5f9;padding-top:20px;">
                            {{ $closing }}
                        </td>
                    </tr>
                @endif
                @if ($bot->email_signature)
                    <tr>
                        <td style="padding:0 40px 28px;color:#475569;font-size:12.5px;line-height:1.7;white-space:pre-line;">
                            {{ $bot->email_signature }}
                        </td>
                    </tr>
                @endif
                <tr>
                    <td style="padding:16px 40px;background-color:#f8fafc;color:#94a3b8;font-size:11px;">
                        Bu e-posta, {{ $client->company_name }} web sitesindeki chatbot üzerinden paylaştığınız bilgilere dayanarak gönderildi.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
