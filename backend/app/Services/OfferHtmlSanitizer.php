<?php

namespace App\Services;

use HTMLPurifier;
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
            'p,br,strong,b,em,i,u,ul,ol,li,a[href|target],'.
            'h1,h2,h3,h4,span[style],div[style],'.
            'table[style|width|cellpadding|cellspacing],thead,tbody,tr,td[style|align|width|colspan],th[style|align|width|colspan],'.
            'img[src|alt|width|height|style],hr'
        );
        $config->set('CSS.AllowedProperties', 'color,background-color,font-size,font-weight,font-family,text-align,padding,margin,border,border-radius,width,height,line-height,text-decoration');
        $config->set('HTML.TargetBlank', true);
        $config->set('Cache.DefinitionImpl', null);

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
