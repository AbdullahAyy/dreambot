<?php

namespace App\Models;

use App\Services\Billing\PriceChangeNotifier;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'monthly_price', 'yearly_price', 'features', 'feature_flags', 'is_active', 'sort_order'])]
class Plan extends Model
{
    use HasFactory;

    /**
     * Superadmin "Planlar" formunda toggle'lanabilen, koda bağlı gerçek
     * yetki bayrakları — `features` kolonuyla (serbest metin, pazarlama
     * amaçlı) KARIŞTIRILMAMALI. Yeni bir özellik plan bazlı kısıtlanacaksa
     * buraya bir anahtar eklenip ilgili controller'da
     * `$client->hasFeature('anahtar')` ile kontrol edilmeli.
     *
     * @var array<string, string>
     */
    public const TOGGLEABLE_FEATURES = [
        'offer_ai_generate' => 'Teklif Mektubu: AI ile Şablon Oluşturma',
        'file_question_type' => 'Soru Akışında Dosya Yükleme Sorusu',
        'widget_theme_customize' => 'Widget Tema/Renk/Font Özelleştirme',
        'widget_text_customize' => 'Chat Metinlerini Özelleştirme',
        'offer_custom_html' => 'Teklif Mektubu: Kendi HTML Şablonu',
        'custom_smtp' => 'Özel SMTP Sunucusu',
        'offer_cc_notifications' => 'Teklif CC / Bildirim Ayarları',
        'export_pdf' => 'PDF Olarak Dışa Aktarma',
        'export_excel' => 'Excel Olarak Dışa Aktarma',
        'reports_access' => 'Raporlar Ekranına Erişim',
        'custom_packages' => 'Özel Paket/Hizmet Tanımlama',
        'branching_flows' => 'Soru Akışında Dallanma (Branching)',
        'custom_mascot_upload' => 'Özel Maskot Yükleme',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'yearly_price' => 'decimal:2',
            'features' => 'array',
            'feature_flags' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Fiyat değişince mevcut aboneler kilitli fiyatla devam eder ve
     * bilgilendirilir (B6, bkz. PriceChangeNotifier).
     */
    protected static function booted(): void
    {
        static::updated(function (self $plan): void {
            foreach (['monthly' => 'monthly_price', 'yearly' => 'yearly_price'] as $period => $column) {
                if ($plan->wasChanged($column)) {
                    app(PriceChangeNotifier::class)->planPriceChanged($plan, $period, (float) $plan->{$column});
                }
            }
        });
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function priceFor(string $billingPeriod): float
    {
        return $billingPeriod === 'yearly' ? (float) $this->yearly_price : (float) $this->monthly_price;
    }

    /**
     * Bilinmeyen/hiç ayarlanmamış bir anahtar için varsayılan olarak
     * `true` döner — mevcut planlarda bu kolon henüz boşken (migration'dan
     * hemen sonra) hiçbir müşterinin aniden bir özelliği kaybetmemesi için.
     */
    public function hasFeature(string $key): bool
    {
        return (bool) ($this->feature_flags[$key] ?? true);
    }
}
