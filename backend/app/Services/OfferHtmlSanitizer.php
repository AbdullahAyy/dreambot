<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_AttrDef_CSS_Length;
use HTMLPurifier_AttrDef_CSS_Multiple;
use HTMLPurifier_Config;

/**
 * Claude'un ürettiği `body_html`, ziyaretçinin (kimliği doğrulanmamış)
 * chatbot'a girdiği serbest metin cevaplarından beslenen bir prompt'un
 * çıktısı — bu yüzden ham haliyle güvenilmez kabul edilip e-postaya
 * gömülmeden önce dar bir izin listesiyle temizleniyor. `emails/offer.blade.php`
 * bu alanı `{!! !!}` ile (escape'siz) bastığı için temizlik burada, kaydetme
 * anında yapılıyor — render anında değil (Görev 8, XSS güvenlik kontrolü).
 */
class OfferHtmlSanitizer
{
    public function sanitize(string $html): string
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,br,strong,b,em,i,ul,ol,li,a[href]');
        $config->set('HTML.TargetBlank', true);
        $config->set('Cache.DefinitionImpl', null);

        $purified = (new HTMLPurifier($config))->purify($html);

        return $this->addNoopenerToBlankLinks($purified);
    }

    /**
     * Teklif Mektubu ekranında client'ın (panel kullanıcısının) kendi
     * yazdığı özel HTML şablonu için — `sanitize()`'dan farklı olarak
     * bunu üreten taraf AI değil, hesabın sahibi olduğu için biraz daha
     * geniş bir izin listesi kullanılıyor (e-posta düzeni için tablo/img/
     * satır içi stil gerekiyor). Yine de script/iframe/form gibi
     * tehlikeli etiketler ve on* event handler'lar HTMLPurifier
     * tarafından koşulsuz süzülür — bu HTML hem e-postaya gömülüyor hem
     * de panelde `{!! !!}` ile (escape'siz) önizleniyor, dolayısıyla
     * "sahibi yazdı, güvenlidir" varsayımıyla sanitize'siz geçilmiyor.
     */
    public function sanitizeCustomTemplate(string $html): string
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed',
            'p[style],br,strong[style],b[style],em[style],i[style],u[style],ul[style],ol[style],li[style],a[href|target|style],'.
            'h1[style],h2[style],h3[style],h4[style],span[style],div[style],'.
            'table[style|width|cellpadding|cellspacing],thead,tbody,tr[style],td[style|align|valign|width|colspan],th[style|align|valign|width|colspan],'.
            'img[src|alt|width|height|style],hr[style]'
        );
        $config->set('CSS.AllowedProperties', [
            'color', 'background', 'background-color', 'font-size', 'font-weight', 'font-style', 'font-family',
            'text-align', 'text-decoration', 'text-transform', 'vertical-align', 'line-height', 'letter-spacing',
            'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
            'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
            'border', 'border-top', 'border-right', 'border-bottom', 'border-left',
            'border-color', 'border-style', 'border-width', 'border-collapse',
            'width', 'height', 'max-width',
            // border-radius KASITLI OLARAK burada listelenmiyor: kurulu
            // HTMLPurifier sürümünde bu özellik yalnızca CSS.Proprietary
            // açıkken tanımlanıyor (biz açmıyoruz). Listede yer alırsa,
            // HTMLPurifier'ın filtresi onu tanımda bulamayıp her çağrıda
            // "not supported" E_USER_WARNING fırlatıyor — Laravel bu
            // warning'i ErrorException'a çevirip isteği 500'e düşürüyor
            // (özel HTML önizlemesi her defasında patlıyordu). Aşağıda
            // manuel olarak (filtre çalıştıktan SONRA) info'ya ekleniyor,
            // böylece hem warning yok hem de border-radius çalışıyor.
        ]);
        $config->set('HTML.TargetBlank', true);
        $config->set('Cache.DefinitionImpl', null);

        $cssDefinition = $config->getCSSDefinition();
        $cssDefinition->info['border-radius'] = new HTMLPurifier_AttrDef_CSS_Multiple(new HTMLPurifier_AttrDef_CSS_Length());

        $purified = (new HTMLPurifier($config))->purify($html);

        return $this->addNoopenerToBlankLinks($purified);
    }

    /**
     * HTMLPurifier's HTML.TargetBlank adds target="_blank" but not the
     * accompanying rel="noopener noreferrer" (no built-in option for it) —
     * without it, the linked page could use window.opener to reach back
     * into the tab that opened it (reverse tabnabbing).
     */
    private function addNoopenerToBlankLinks(string $html): string
    {
        if (! str_contains($html, 'target="_blank"')) {
            return $html;
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        foreach ($dom->getElementsByTagName('a') as $anchor) {
            if ($anchor->getAttribute('target') === '_blank') {
                $anchor->setAttribute('rel', 'noopener noreferrer');
            }
        }

        $wrapper = $dom->getElementsByTagName('div')->item(0);
        $innerHtml = '';
        foreach ($wrapper->childNodes as $child) {
            $innerHtml .= $dom->saveHTML($child);
        }

        return $innerHtml;
    }
}
