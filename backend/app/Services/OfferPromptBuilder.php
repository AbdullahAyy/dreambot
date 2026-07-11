<?php

namespace App\Services;

use App\Models\ChatSession;
use App\Models\Package;
use Illuminate\Support\Collection;

/**
 * ChatSession'ın client profili (paketler, sektör, ton) ile ziyaretçinin
 * verdiği cevapları birleştirip ClaudeService'e gönderilecek prompt'u ve
 * beklenen JSON şemasını üretir (Görev 5.2).
 */
class OfferPromptBuilder
{
    protected const TONE_LABELS = [
        'resmi' => 'resmi ve kurumsal',
        'samimi' => 'samimi ve sıcak',
        'esprili' => 'esprili ve enerjik',
        'profesyonel' => 'profesyonel ve net',
    ];

    public function buildSystemPrompt(ChatSession $session): string
    {
        $client = $session->bot->client;
        $tone = self::TONE_LABELS[$client->ai_tone] ?? 'profesyonel ve net';
        $packages = $this->formatPackages($client->packages()->get());

        return <<<PROMPT
        Sen, "{$client->company_name}" adlı bir işletme için potansiyel
        müşterilere kişiselleştirilmiş teklif e-postaları hazırlayan bir satış
        asistanısın.

        İşletme sektörü: {$client->sector}
        İşletme açıklaması: {$client->description}
        Kullanılacak üslup: {$tone}
        {$this->formatExtraInfo($client->ai_extra_info)}
        Sunulan paketler:
        {$packages}

        Görevin: ziyaretçinin chatbot'ta verdiği cevaplara göre ona en uygun
        paketi öner ve kişiselleştirilmiş bir teklif e-postası metni yaz.
        body_html alanı basit HTML etiketleri içerebilir (p, strong, ul, li) —
        tam bir HTML dokümanı değil, sadece e-posta gövdesi.
        PROMPT;
    }

    public function buildUserMessage(ChatSession $session): string
    {
        $answers = $session->answers()
            ->with('question')
            ->orderBy('answered_at')
            ->get()
            // E-posta adresi sadece teslimat için toplanıyor, teklif içeriğiyle
            // ilgisi yok — Claude'a gönderilen prompt'a dahil edilmiyor.
            // Dosya cevapları da hariç tutuluyor: answer_value bu tipte
            // {path, original_name, size} içeren bir JSON — dahil edilirse
            // hem anlamsız gürültü olur hem de sunucudaki iç storage path'i
            // dış bir AI servisine düz metin olarak sızmış olur.
            ->reject(fn ($answer) => in_array($answer->question->type, ['email', 'file'], true))
            ->map(function ($answer) {
                $decoded = json_decode($answer->answer_value, true);
                $value = is_array($decoded) ? implode(', ', $decoded) : $answer->answer_value;

                return "- {$answer->question->question_text}: {$value}";
            })
            ->implode("\n");

        return "Ziyaretçinin cevapları:\n{$answers}";
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'subject' => ['type' => 'string'],
                'body_html' => ['type' => 'string'],
                'price_range' => ['type' => 'string'],
                'recommended_package' => ['type' => 'string'],
            ],
            'required' => ['subject', 'body_html', 'price_range', 'recommended_package'],
            'additionalProperties' => false,
        ];
    }

    protected const PRICE_TYPE_LABELS = [
        'fixed' => '',
        'starting_from' => "'den itibaren",
        'monthly' => '/ay',
    ];

    /**
     * Panel kullanıcısının Teklif Mektubu > Ayarlar ekranından girdiği,
     * AI'a aktarılacak serbest metin ekstra bilgi — boşsa prompt'ta hiç yer kaplamasın diye satır tamamen atlanıyor.
     */
    protected function formatExtraInfo(?string $extraInfo): string
    {
        return blank($extraInfo) ? '' : "Ekstra bilgi: {$extraInfo}\n";
    }

    /**
     * @param  Collection<int, Package>  $packages
     */
    protected function formatPackages(Collection $packages): string
    {
        if ($packages->isEmpty()) {
            return 'Tanımlı paket yok — genel bir fiyat aralığı öner.';
        }

        return $packages
            ->map(function (Package $package) {
                $price = number_format((float) $package->price, 2, ',', '.').'₺'.(self::PRICE_TYPE_LABELS[$package->price_type] ?? '');
                $lines = ["- {$package->name}: {$price}"];

                if ($package->description) {
                    $lines[] = "  Açıklama: {$package->description}";
                }

                if ($package->features) {
                    $lines[] = '  Özellikler: '.implode(', ', $package->features);
                }

                if ($package->delivery_time) {
                    $lines[] = "  Teslim süresi: {$package->delivery_time}";
                }

                if ($package->target_audience) {
                    $lines[] = "  Hedef kitle: {$package->target_audience}";
                }

                return implode("\n", $lines);
            })
            ->implode("\n");
    }
}
