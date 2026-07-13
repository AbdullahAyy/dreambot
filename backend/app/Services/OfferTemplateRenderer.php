<?php

namespace App\Services;

use App\Models\Bot;

/**
 * Teklif Mektubu ekranında seçilen şablonu (3 hazır tasarım ya da bot'un
 * kendi özel HTML'i) gerçek teklif verisiyle birleştirip gönderime hazır
 * HTML üretir. `OfferMail` (gerçek gönderim) ve `OfferTemplateController`
 * (panel içi canlı önizleme) aynı metodu kullanır — böylece önizlemede
 * görülen çıktı ile gerçekte gönderilen e-posta birbirinden asla sapmaz.
 */
class OfferTemplateRenderer
{
    public function __construct(private readonly OfferHtmlSanitizer $sanitizer) {}

    /**
     * @param  array{subject: string, body_html: string, price_range: string, recommended_package: string}  $offerData
     */
    public function render(Bot $bot, array $offerData, string $recipientEmail): string
    {
        if ($bot->offer_template === 'custom') {
            return $this->renderCustom($bot, $offerData, $recipientEmail);
        }

        return $this->renderPreset($bot, $offerData, $recipientEmail);
    }

    protected function renderPreset(Bot $bot, array $offerData, string $recipientEmail): string
    {
        $template = in_array($bot->offer_template, ['classic', 'modern', 'corporate'], true)
            ? $bot->offer_template
            : 'classic';

        $defaults = $this->defaultsFor($template);

        return view("emails.offer-templates.{$template}", [
            'bot' => $bot,
            'client' => $bot->client,
            'offer' => $offerData,
            'recipientEmail' => $recipientEmail,
            'heading' => filled($bot->offer_heading) ? $bot->offer_heading : $defaults['heading'],
            'intro' => filled($bot->offer_intro) ? $bot->offer_intro : $defaults['intro'],
            'closing' => filled($bot->offer_closing) ? $bot->offer_closing : $defaults['closing'],
            'accentColor' => $bot->offer_accent_color ?: ($bot->theme_color ?: '#10b981'),
            'ctaLabel' => filled($bot->offer_cta_label) ? $bot->offer_cta_label : 'Teklifi İncele',
            'ctaUrl' => $this->resolveCtaUrl($bot),
            'showMascot' => $bot->offer_show_mascot,
        ])->render();
    }

    /**
     * Kaydetme sırasında `required_if:offer_template,custom` zaten
     * boş bırakılmasını engelliyor (bkz. OfferTemplateController) —
     * ama önizlemede (henüz hiçbir şey yazılmamışken) burası da
     * çağrılabiliyor. O durumda hata fırlatmak/varsayılana düşmek
     * yerine bilerek boş bir sayfa döndürülür (kullanıcı ne yazdıysa
     * onu görsün, şablonun *başka* bir versiyonunu değil).
     */
    protected function renderCustom(Bot $bot, array $offerData, string $recipientEmail): string
    {
        if (blank($bot->offer_custom_html)) {
            return '';
        }

        $html = strtr($bot->offer_custom_html, $this->mergeTags($bot, $offerData, $recipientEmail));

        return $this->sanitizer->sanitizeCustomTemplate($html);
    }

    /**
     * CTA butonunun gideceği adres: bot'un kendi girdiği URL öncelikli,
     * yoksa client'ın web sitesi, o da yoksa (eskiden olduğu gibi)
     * bir mailto: adresine düşülür.
     */
    protected function resolveCtaUrl(Bot $bot): string
    {
        if (filled($bot->offer_cta_url)) {
            return $bot->offer_cta_url;
        }

        if (filled($bot->client?->website_url)) {
            return $bot->client->website_url;
        }

        $host = $bot->client?->website_url ? parse_url($bot->client->website_url, PHP_URL_HOST) : null;

        return 'mailto:'.($bot->email_reply_to ?: 'info@'.($host ?: 'example.com'));
    }

    /**
     * Özel HTML şablonunda kullanılabilecek merge-tag'ler ve gerçek
     * değerleri. Panel UI'daki merge-tag listesiyle (bkz.
     * resources/views/bots/offer-template.blade.php) senkron tutulmalı.
     *
     * @param  array{subject: string, body_html: string, price_range: string, recommended_package: string}  $offerData
     * @return array<string, string>
     */
    public function mergeTags(Bot $bot, array $offerData, string $recipientEmail): array
    {
        $client = $bot->client;

        return [
            '{{ teklif_konusu }}' => e($offerData['subject'] ?? ''),
            '{{ teklif_icerik }}' => $offerData['body_html'] ?? '',
            '{{ fiyat_araligi }}' => e($offerData['price_range'] ?? ''),
            '{{ onerilen_paket }}' => e($offerData['recommended_package'] ?? ''),
            '{{ sirket_adi }}' => e($client?->company_name ?? ''),
            '{{ bot_adi }}' => e($bot->name ?? ''),
            '{{ imza }}' => nl2br(e($bot->email_signature ?? '')),
            '{{ alici_email }}' => e($recipientEmail),
            '{{ tarih }}' => now()->format('d.m.Y'),
            '{{ cta_metni }}' => e(filled($bot->offer_cta_label) ? $bot->offer_cta_label : 'Teklifi İncele'),
            '{{ cta_link }}' => e($this->resolveCtaUrl($bot)),
            '{{ vurgu_rengi }}' => e($bot->offer_accent_color ?: ($bot->theme_color ?: '#10b981')),
        ];
    }

    /**
     * Panel önizlemesinde gerçek bir teklif/ziyaretçi olmadan şablonu
     * göstermek için kullanılan örnek veri.
     *
     * @return array{subject: string, body_html: string, price_range: string, recommended_package: string}
     */
    public function sampleOfferData(): array
    {
        return [
            'subject' => 'Size Özel Hazırladığımız Teklif',
            'body_html' => '<p>Paylaştığınız bilgilere göre işletmeniz için en uygun çözümü hazırladık. '.
                'Aşağıdaki paket, ihtiyaçlarınıza en uygun seçenek olarak öne çıkıyor:</p>'.
                '<ul><li>İhtiyacınıza özel kapsam</li><li>Hızlı teslimat süreci</li><li>Şeffaf fiyatlandırma</li></ul>',
            'price_range' => '5.000₺ – 8.000₺',
            'recommended_package' => 'Profesyonel Paket',
        ];
    }

    public function sampleRecipientEmail(): string
    {
        return 'ornek.ziyaretci@eposta.com';
    }

    /**
     * @return array{heading: string, intro: string, closing: string}
     */
    protected function defaultsFor(string $template): array
    {
        return match ($template) {
            'modern' => [
                'heading' => 'Teklifiniz Hazır! 🎉',
                'intro' => 'Bize bıraktığınız bilgilere göre sizin için özel bir teklif hazırladık.',
                'closing' => 'Sorularınız için bize istediğiniz zaman ulaşabilirsiniz.',
            ],
            'corporate' => [
                'heading' => 'Ticari Teklif',
                'intro' => 'Talebiniz doğrultusunda hazırlanan teklifimizi bilgilerinize sunarız.',
                'closing' => 'Değerlendirmeniz için teşekkür ederiz. Saygılarımızla.',
            ],
            default => [
                'heading' => 'Size Özel Teklifiniz Hazır',
                'intro' => 'Chatbot üzerinden paylaştığınız bilgilere göre bir teklif hazırladık.',
                'closing' => 'Bizi tercih ettiğiniz için teşekkür ederiz.',
            ],
        };
    }
}
