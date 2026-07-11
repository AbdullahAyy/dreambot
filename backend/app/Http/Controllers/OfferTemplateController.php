<?php

namespace App\Http\Controllers;

use App\Models\Bot;
use App\Services\ClaudeService;
use App\Services\OfferHtmlPromptBuilder;
use App\Services\OfferTemplateRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Teklif Mektubu ekranı: bot başına 3 hazır şablondan biri seçilip
 * (başlık/giriş/kapanış metni, vurgu rengi, CTA metni, maskot gösterimi)
 * özelleştirilebilir, ya da merge-tag'ler içeren tamamen özel bir HTML
 * kullanılabilir (bkz. Bot::OFFER_TEMPLATES, OfferTemplateRenderer).
 * Yetkilendirme BotController'daki ile aynı desen: BotPolicy üzerinden.
 */
class OfferTemplateController extends Controller
{
    private const MAX_AI_GENERATIONS_PER_HOUR = 20;

    public function edit(Bot $bot, OfferTemplateRenderer $renderer): View
    {
        $this->authorize('update', $bot);

        // Şablon seçim kartlarının altında gösterilen küçük görsel
        // önizlemeler — her hazır şablonu bot'un KENDİ vurgu rengi/maskot
        // ayarıyla (ama o şablonun kendi varsayılan başlık/metinleriyle)
        // örnek verilerle render eder. "Kendi HTML'im" için önizleme yok
        // (henüz içerik yazılmadı), kartta sabit bir ikon gösterilir.
        $templatePreviews = collect(['classic', 'modern', 'corporate'])
            ->mapWithKeys(function (string $template) use ($bot, $renderer) {
                $previewBot = (clone $bot)->fill(['offer_template' => $template]);

                return [$template => $renderer->render($previewBot, $renderer->sampleOfferData(), $renderer->sampleRecipientEmail())];
            });

        return view('bots.offer-template', compact('bot', 'templatePreviews'));
    }

    public function update(Request $request, Bot $bot): RedirectResponse
    {
        $this->authorize('update', $bot);

        $validated = $request->validate($this->rules());
        $validated['offer_show_mascot'] = $request->boolean('offer_show_mascot');

        $bot->update($validated);

        return redirect()->route('bots.offer-template.edit', $bot)->with('status', 'Teklif mektubu güncellendi.');
    }

    /**
     * Formda o an yazılı olan (henüz kaydedilmemiş) değerlerle örnek
     * veri kullanarak canlı bir önizleme render eder — panel tarafında
     * bir iframe'e `srcdoc` olarak basılır. Gerçek gönderimle
     * (OfferMail) birebir aynı OfferTemplateRenderer kullanılır.
     *
     * Kasıtlı olarak `$request->validate()` KULLANILMAZ: bu bir kayıt
     * işlemi değil, hiçbir girdi (ör. özel HTML alanı boş) burada "hata"
     * sayılmamalı. Doğrulama fırlatsaydı Laravel bunu (fetch isteği JSON
     * beklemediği için) sayfaya geri redirect ederdi — fetch bu
     * redirect'i takip edip dönen paneli olduğu gibi iframe'e basardı
     * (canlıda görülen "önizlemede panelin kopyası çıkıyor" hatası).
     * Burada tek amaç en kötü ihtimalle zararsız bir çıktı üretmek.
     */
    public function preview(Request $request, Bot $bot, OfferTemplateRenderer $renderer): Response
    {
        $this->authorize('update', $bot);

        $template = $request->string('offer_template')->toString();

        $previewBot = (clone $bot)->fill([
            'offer_template' => in_array($template, Bot::OFFER_TEMPLATES, true) ? $template : 'classic',
            'offer_heading' => $request->input('offer_heading'),
            'offer_intro' => $request->input('offer_intro'),
            'offer_closing' => $request->input('offer_closing'),
            'offer_accent_color' => $request->input('offer_accent_color'),
            'offer_cta_label' => $request->input('offer_cta_label'),
            'offer_cta_url' => $request->input('offer_cta_url'),
            'offer_show_mascot' => $request->boolean('offer_show_mascot'),
            'offer_custom_html' => $request->input('offer_custom_html'),
        ]);

        $html = $renderer->render($previewBot, $renderer->sampleOfferData(), $renderer->sampleRecipientEmail());

        return response(view('emails.offer-wrapper', ['renderedHtml' => $html])->render());
    }

    /**
     * "Kendi HTML'im" ekranındaki "AI ile Oluştur" butonu: kullanıcının
     * serbest metinle tarif ettiği tasarımı Claude'a anlatıp merge-tag'li,
     * e-posta uyumlu bir HTML şablonu ürettirir. Üretilen HTML doğrudan
     * kaydedilmez — panelde textarea'ya basılır, kullanıcı isterse
     * düzenleyip sonra "Kaydet"e basar.
     */
    public function generateHtml(Request $request, Bot $bot, ClaudeService $claude, OfferHtmlPromptBuilder $builder): JsonResponse
    {
        $this->authorize('update', $bot);

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $withinLimit = RateLimiter::attempt(
            'offer-template-ai:'.$bot->id,
            self::MAX_AI_GENERATIONS_PER_HOUR,
            fn () => true,
            3600,
        );

        if (! $withinLimit) {
            return response()->json(['message' => 'Çok fazla oluşturma isteği yapıldı, birazdan tekrar deneyin.'], 429);
        }

        try {
            $result = $claude->generateStructuredJson(
                $builder->buildSystemPrompt(),
                $builder->buildUserMessage($validated['description']),
                $builder->jsonSchema(),
            );
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Şablon oluşturulamadı, lütfen tekrar deneyin.'], 502);
        }

        return response()->json(['html' => $result['html'] ?? '']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'offer_template' => ['required', Rule::in(Bot::OFFER_TEMPLATES)],
            'offer_heading' => ['nullable', 'string', 'max:255'],
            'offer_intro' => ['nullable', 'string', 'max:1000'],
            'offer_closing' => ['nullable', 'string', 'max:1000'],
            'offer_accent_color' => ['nullable', 'string', 'max:7'],
            'offer_cta_label' => ['nullable', 'string', 'max:60'],
            'offer_cta_url' => ['nullable', 'url', 'max:255'],
            'offer_show_mascot' => ['sometimes', 'boolean'],
            'offer_custom_html' => ['nullable', 'string', 'max:20000', 'required_if:offer_template,custom'],
        ];
    }
}
