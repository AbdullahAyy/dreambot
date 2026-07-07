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

        return (new HTMLPurifier($config))->purify($html);
    }
}
