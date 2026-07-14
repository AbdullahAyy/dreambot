<?php

namespace App\Services;

/**
 * Teklif Mektubu ekranındaki "AI ile Oluştur" butonu için Claude'a
 * gönderilecek prompt'u kurar — kullanıcı kendi cümleleriyle ne istediğini
 * anlatır, Claude merge-tag'li (bkz. OfferTemplateRenderer::mergeTags),
 * e-posta istemcileriyle uyumlu (tablo tabanlı, satır içi stil) bir HTML
 * şablonu üretir. Üretilen HTML, kaydetme/gönderme anında zaten
 * OfferHtmlSanitizer::sanitizeCustomTemplate() ile süzülüyor; burada
 * ayrıca sanitize edilmiyor çünkü kullanıcı önce textarea'da görüp
 * düzenleyebiliyor.
 */
class OfferHtmlPromptBuilder
{
    public function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
        Sen, B2B şirketlerin ziyaretçilerine gönderdiği "teklif mektubu"
        e-postaları için HTML şablon tasarlayan bir uzmansın.

        Kurallar (e-posta istemcileriyle uyumluluk için ZORUNLU):
        - Yalnızca tablo tabanlı (<table>, <tr>, <td>) bir düzen kullan,
          <div>/flexbox/grid ile düzen KURMA (Outlook gibi istemciler
          desteklemez). Küçük vurgular için <span style="..."> olur.
        - Tüm stiller satır içi (inline style="...") olmalı, <style> etiketi
          veya class tabanlı CSS KULLANMA.
        - <script>, <iframe>, <form>, harici font/JS KULLANMA.
        - İzin verilen etiketler: p, br, strong, b, em, i, u, ul, ol, li, a,
          h1-h4, span, table, thead, tbody, tr, td, th, img, hr.
        - İzin verilen inline CSS property'leri (başkaları sessizce
          silinir, ör. box-shadow, position, gradient KULLANMA): color,
          background, background-color, font-size, font-weight,
          font-style, font-family, text-align, text-decoration,
          text-transform, vertical-align, line-height, letter-spacing,
          padding(-top/right/bottom/left), margin(-top/right/bottom/left),
          border(-top/right/bottom/left/color/style/width/radius/collapse),
          width, height, max-width. (display KULLANMA, güvenlik nedeniyle
          desteklenmiyor.)

        Aşağıdaki merge-tag'lerden anlamlı olanları uygun yerlere yerleştir
        (hepsini kullanmak ZORUNLU değil, ama {{ teklif_icerik }} MUTLAKA
        bulunmalı — bu, AI'ın ürettiği asıl teklif metnidir):
        - {{ teklif_konusu }} — teklifin konusu/başlığı
        - {{ teklif_icerik }} — AI'ın oluşturduğu teklif metni (HTML, zaten
          <p>/<ul> gibi basit taglar içerir) — MUTLAKA dahil et
        - {{ fiyat_araligi }} — tahmini fiyat aralığı
        - {{ onerilen_paket }} — önerilen paket adı
        - {{ sirket_adi }} — şirketin adı
        - {{ bot_adi }} — bot adı
        - {{ imza }} — gönderen e-posta imzası
        - {{ alici_email }} — ziyaretçinin e-posta adresi
        - {{ tarih }} — gönderim tarihi
        - {{ cta_metni }} — çağrı-to-action buton metni
        - {{ cta_link }} — çağrı-to-action buton linki (bir <a href="{{ cta_link }}">
          etiketinde MUTLAKA kullan, asla uydurma bir URL yazma)
        - {{ vurgu_rengi }} — kullanıcının seçtiği vurgu rengi (hex, ör. #10b981) —
          buton/başlık arka planı gibi vurgu öğelerinde style içinde kullan

        Kullanıcının isteğini oku ve tarif ettiği tasarıma uygun, komple,
        gönderime hazır bir HTML şablonu üret. Kullanıcı renk/stil
        belirtmediyse sade ve profesyonel bir tasarım seç, {{ vurgu_rengi }}
        etiketini vurgu için kullan.
        PROMPT;
    }

    public function buildUserMessage(string $description): string
    {
        return "Kullanıcının tarif ettiği teklif mektubu tasarımı:\n\n{$description}";
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'html' => ['type' => 'string'],
            ],
            'required' => ['html'],
            'additionalProperties' => false,
        ];
    }
}
