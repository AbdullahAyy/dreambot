<?php

namespace App\Http\Controllers;

use App\Models\Bot;
use App\Services\OfferTemplateRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Teklif Mektubu ekranı: bot başına 3 hazır şablondan biri seçilip
 * (başlık/giriş/kapanış metni, vurgu rengi, CTA metni, maskot gösterimi)
 * özelleştirilebilir, ya da merge-tag'ler içeren tamamen özel bir HTML
 * kullanılabilir (bkz. Bot::OFFER_TEMPLATES, OfferTemplateRenderer).
 * Yetkilendirme BotController'daki ile aynı desen: BotPolicy üzerinden.
 */
class OfferTemplateController extends Controller
{
    public function edit(Bot $bot): View
    {
        $this->authorize('update', $bot);

        return view('bots.offer-template', compact('bot'));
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
     */
    public function preview(Request $request, Bot $bot, OfferTemplateRenderer $renderer): Response
    {
        $this->authorize('update', $bot);

        $validated = $request->validate($this->rules());
        $validated['offer_show_mascot'] = $request->boolean('offer_show_mascot');

        $previewBot = (clone $bot)->fill($validated);

        $html = $renderer->render($previewBot, $renderer->sampleOfferData(), $renderer->sampleRecipientEmail());

        return response(view('emails.offer-wrapper', ['renderedHtml' => $html])->render());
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
            'offer_show_mascot' => ['sometimes', 'boolean'],
            'offer_custom_html' => ['nullable', 'string', 'max:20000', 'required_if:offer_template,custom'],
        ];
    }
}
