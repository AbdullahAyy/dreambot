<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Support\BotDomains;
use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

// client_id kasıtlı olarak dışarıda: her zaman ilgili Client ilişkisi
// üzerinden (client->bots()->create()) set edilir, mass-assignment ile değil.
#[Fillable([
    'name', 'public_key', 'domain', 'is_active', 'banned_at', 'paused_at', 'mascot_image', 'theme_color', 'welcome_message', 'position', 'auto_open_seconds', 'email_signature', 'email_reply_to',
    'widget_theme', 'widget_bg_color', 'widget_font', 'widget_strings',
    'offer_template', 'offer_heading', 'offer_intro', 'offer_closing', 'offer_accent_color', 'offer_cta_label', 'offer_cta_url', 'offer_show_mascot', 'offer_custom_html',
    'offer_cc_email', 'offer_notify_on_send', 'offer_notify_email',
    'smtp_enabled', 'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'smtp_encryption', 'smtp_from_address', 'smtp_from_name',
])]
#[Hidden(['smtp_password'])]
class Bot extends Model
{
    use BelongsToClient, HasFactory;

    protected static function booted(): void
    {
        // Faz 2.9: CORS izin listesi bot domain'lerinden üretiliyor.
        static::saved(function (Bot $bot) {
            if ($bot->wasChanged(['domain', 'banned_at']) || $bot->wasRecentlyCreated) {
                BotDomains::forget();
            }
        });
        static::deleted(fn () => BotDomains::forget());
    }

    /**
     * Panelde seçilebilecek hazır maskotlar (public/images/mascots/ altında).
     *
     * @var list<string>
     */
    public const MASCOT_PRESETS = [
        'mascot-1.svg',
        'mascot-2.svg',
        'mascot-3.svg',
        'mascot-4.svg',
        'mascot-5.svg',
    ];

    /**
     * Widget iframe'inin host sayfadaki konumu.
     *
     * @var list<string>
     */
    public const POSITIONS = ['bottom-right', 'bottom-left'];

    /**
     * Widget panelinin açık/koyu tema seçenekleri — bkz. widget/src/utils/theme.js
     * (aynı anahtarlarla senkron tutulmalı).
     *
     * @var list<string>
     */
    public const WIDGET_THEMES = ['dark', 'light'];

    /**
     * Widget'ta seçilebilecek hazır fontlar — bkz. widget/src/utils/fonts.js
     * (aynı anahtarlarla senkron tutulmalı).
     *
     * @var list<string>
     */
    public const WIDGET_FONTS = ['system', 'inter', 'poppins', 'roboto', 'nunito', 'montserrat', 'plus-jakarta'];

    /**
     * Teklif Mektubu ekranında seçilebilecek şablonlar — ilk üçü hazır
     * tasarım (bkz. resources/views/emails/offer-templates/), 'custom'
     * ise bot->offer_custom_html'in merge-tag'ler çözülüp gönderildiği
     * serbest HTML modu (bkz. OfferTemplateRenderer).
     *
     * @var list<string>
     */
    public const OFFER_TEMPLATES = ['classic', 'modern', 'corporate', 'custom'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'banned_at' => 'datetime',
            'paused_at' => 'datetime',
            'auto_open_seconds' => 'integer',
            'offer_show_mascot' => 'boolean',
            'offer_notify_on_send' => 'boolean',
            'widget_strings' => 'array',
            'smtp_enabled' => 'boolean',
            'smtp_port' => 'integer',
            'smtp_password' => 'encrypted',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return HasMany<QuestionFlow, $this> */
    public function questionFlows(): HasMany
    {
        return $this->hasMany(QuestionFlow::class);
    }

    /** @return HasMany<ChatSession, $this> */
    public function chatSessions(): HasMany
    {
        return $this->hasMany(ChatSession::class);
    }

    /** @return HasMany<SiteVisit, $this> */
    public function siteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class);
    }

    /**
     * En güncel yayınlanmış (is_active) soru akışı.
     */
    protected function activeFlow(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->questionFlows()
                ->where('is_active', true)
                ->orderByDesc('version')
                ->first(),
        );
    }

    /**
     * Bot aktif edilebilir mi: en az bir soru içeren VE bunlardan biri
     * e-posta tipinde olan bir akışı olmalı — teklif e-postası
     * ziyaretçiye ancak e-posta tipi bir soru cevaplanmışsa gönderilebilir
     * (bkz. SendOfferEmailJob::resolveRecipientEmail). E-posta sorusu
     * olmayan bir akış "aktif" görünse de teklif hiçbir zaman ulaşmaz.
     */
    public function isReadyForActivation(): bool
    {
        $questions = $this->activeFlow?->questions();

        return (bool) $questions?->exists() && (bool) $questions?->where('type', 'email')->exists();
    }

    /**
     * Superadmin tarafından banlanmış mı — bu doluyken bot sahibi kendi
     * panelinden botu bir daha aktif edemez, yalnızca superadmin
     * (`BotController`'da aktif ederken bu alanı temizler) geri açabilir.
     */
    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    /**
     * Maskotun tam URL'i: hazır maskotsa public asset, özel yüklemeyse
     * storage diski üzerinden çözülür. Maskot seçilmemişse null döner
     * (arayüzde jenerik bot ikonu gösterilir).
     */
    protected function mascotImageUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! $this->mascot_image) {
                    return null;
                }

                if (str_starts_with($this->mascot_image, 'preset:')) {
                    $preset = substr($this->mascot_image, 7);

                    return in_array($preset, self::MASCOT_PRESETS, true)
                        ? asset("images/mascots/{$preset}")
                        : null;
                }

                return FileStorage::media()->url($this->mascot_image);
            },
        );
    }
}
