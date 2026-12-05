<?php

namespace App\Models;

use App\Support\FileStorage;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

// role/client_id kasıtlı olarak dışarıda: ayrıcalık yükseltme veya başka bir
// client'a bağlanma hiçbir mass-assignment yoluyla mümkün olmasın diye,
// bu iki alan her zaman doğrudan atama ile set edilir (bkz. RegisteredUserController).
/**
 * Enum değerleri ham SQL ile değiştirildiği için (2026_07_07_130000_remove_agency_layer)
 * statik analiz migration'lardan okuyamıyor; gerçek değerler burada.
 *
 * @property 'superadmin'|'user' $role
 */
#[Fillable(['name', 'email', 'password', 'avatar'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Panelde seçilebilecek hazır avatarlar (public/images/avatars/ altında).
     *
     * @var list<string>
     */
    public const AVATAR_PRESETS = [
        'avatar-1.svg',
        'avatar-2.svg',
        'avatar-3.svg',
        'avatar-4.svg',
        'avatar-5.svg',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_set_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * `two_factor_secret` üretilmiş olması yeterli değil — kullanıcı ilk
     * doğrulama kodunu doğru girene kadar 2FA login akışında devreye
     * girmez (bkz. TwoFactorAuthenticationController::confirm()).
     */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    /**
     * false ise kullanıcı hiç kendi şifresini belirlememiştir (ör. Google ile
     * kayıt olmuş, DB'deki hash rastgele üretilmiş ve kendisine hiç
     * gösterilmemiştir) — "current_password" gerektiren akışlar (şifre
     * değiştirme, hesap silme) bu durumda o kontrolü atlamalı, aksi halde
     * kullanıcı asla bilmediği bir şifreyi girmeye zorlanıp kilitlenir.
     */
    public function hasUsablePassword(): bool
    {
        return $this->password_set_at !== null;
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');
    }

    /**
     * Avatarın tam URL'i: hazır avatarsa public asset, özel yüklemeyse
     * storage diski üzerinden çözülür. Avatar seçilmemişse null döner
     * (arayüzde gri silüet gösterilir).
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->avatar) {
                return null;
            }

            if (str_starts_with($this->avatar, 'preset:')) {
                $preset = substr($this->avatar, 7);

                return in_array($preset, self::AVATAR_PRESETS, true)
                    ? asset("images/avatars/{$preset}")
                    : null;
            }

            return FileStorage::media()->url($this->avatar);
        });
    }
}
