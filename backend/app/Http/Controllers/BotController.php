<?php

namespace App\Http\Controllers;

use App\Models\Bot;
use App\Support\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BotController extends Controller
{
    private const NOT_READY_MESSAGE = 'Bot aktif edilemiyor: soru akışında en az bir soru ve bunlardan biri e-posta tipinde olmalı.';

    private const SUBSCRIPTION_INACTIVE_MESSAGE = 'Bot aktif edilemiyor: aboneliğiniz aktif değil. Botu tekrar aktif edebilmek için önce abonelik durumunuzu düzeltin.';

    private const BANNED_MESSAGE = 'Bu bot yönetici tarafından pasife alındı. Tekrar aktif edilmesi için bizimle iletişime geçin.';

    /**
     * Bot ayarları: kullanıcı kendi bot'una, superadmin her bot'a erişebilir
     * — yetki BotPolicy üzerinden kontrol edilir.
     */
    public function edit(Bot $bot): View
    {
        $this->authorize('update', $bot);

        return view('bots.edit', compact('bot'));
    }

    public function update(Request $request, Bot $bot): RedirectResponse
    {
        $this->authorize('update', $bot);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
            'theme_color' => ['nullable', 'string', 'max:7'],
            'widget_theme' => ['nullable', 'string', Rule::in(Bot::WIDGET_THEMES)],
            'widget_bg_color' => ['nullable', 'string', 'max:7'],
            'widget_font' => ['nullable', 'string', Rule::in(Bot::WIDGET_FONTS)],
            'welcome_message' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'mascot_image' => ['nullable', 'image', 'max:2048'],
            'mascot_choice' => ['nullable', 'string', Rule::in(Bot::MASCOT_PRESETS)],
            'position' => ['required', 'string', Rule::in(Bot::POSITIONS)],
            'auto_open_seconds' => ['nullable', 'integer', 'min:0', 'max:120'],
            'email_signature' => ['nullable', 'string', 'max:2000'],
            'email_reply_to' => ['nullable', 'email', 'max:255'],
        ]);

        // Yüklenen dosya/hazır maskot seçimi bu iki alanla ayrıca ele alınır,
        // ham UploadedFile nesnesinin update()'e sızmaması için validated'dan çıkarılır.
        unset($validated['mascot_image'], $validated['mascot_choice']);

        if ($request->boolean('remove_mascot')) {
            $this->forgetUploadedMascot($bot);
            $validated['mascot_image'] = null;
        } elseif ($request->hasFile('mascot_image')) {
            abort_unless($bot->client->hasFeature('custom_mascot_upload'), 403, 'Özel maskot yükleme mevcut planınızda yer almıyor.');
            $this->forgetUploadedMascot($bot);
            $validated['mascot_image'] = $request->file('mascot_image')->store('mascots', FileStorage::mediaDiskName());
        } elseif ($request->filled('mascot_choice')) {
            $this->forgetUploadedMascot($bot);
            $validated['mascot_image'] = 'preset:'.$request->string('mascot_choice');
        }

        // Plan bu özelliği içermiyorsa formda gönderilen değerler ne olursa
        // olsun sessizce varsayılana döner — sert bir 403 yerine, aksi halde
        // plan düşürüldüğünde (daha önce özelleştirilmiş bir bot'ta) formun
        // BAŞKA hiçbir alanı bile kaydedilemezdi (bkz. widget_theme/font
        // her zaman bir değerle gönderiliyor, "dokunulmadı" ile "sıfırlandı"
        // formdan ayırt edilemiyor).
        if (! $bot->client->hasFeature('widget_theme_customize')) {
            $validated['widget_theme'] = 'dark';
            $validated['widget_bg_color'] = null;
            $validated['widget_font'] = 'system';
        }

        $validated['is_active'] = $request->boolean('is_active');
        $activating = $validated['is_active'] && ! $bot->is_active;
        $deactivating = ! $validated['is_active'] && $bot->is_active;
        $isSuperadmin = $request->user()->isSuperadmin();

        if ($activating && $bot->isBanned() && ! $isSuperadmin) {
            return back()->withErrors(['is_active' => self::BANNED_MESSAGE])->withInput();
        }

        if ($activating && ! $bot->isReadyForActivation()) {
            return back()->withErrors(['is_active' => self::NOT_READY_MESSAGE])->withInput();
        }

        if ($activating && ! $bot->client->subscription?->isActive()) {
            return back()->withErrors(['is_active' => self::SUBSCRIPTION_INACTIVE_MESSAGE])->withInput();
        }

        if ($activating) {
            $validated['banned_at'] = null;
        } elseif ($deactivating && $isSuperadmin) {
            $validated['banned_at'] = now();
        }

        // Elle açma/kapama abonelik kaynaklı duraklatmayı geçersiz kılar:
        // kullanıcının kapattığı bot ödeme gelince kendiliğinden açılmaz.
        if ($activating || $deactivating) {
            $validated['paused_at'] = null;
        }

        $bot->update($validated);

        return redirect()->route('bots.edit', $bot)->with('status', 'Bot ayarları güncellendi.');
    }

    /**
     * Topbar'daki hızlı aktif/pasif toggle'ı — en az bir soru eklenmeden
     * bot aktif edilemez, aksi halde 422 + uyarı mesajı döner.
     */
    public function toggleActive(Request $request, Bot $bot): JsonResponse
    {
        $this->authorize('update', $bot);

        $activating = ! $bot->is_active;
        $isSuperadmin = $request->user()->isSuperadmin();

        if ($activating && $bot->isBanned() && ! $isSuperadmin) {
            return response()->json(['message' => self::BANNED_MESSAGE], 422);
        }

        if ($activating && ! $bot->isReadyForActivation()) {
            return response()->json(['message' => self::NOT_READY_MESSAGE], 422);
        }

        if ($activating && ! $bot->client->subscription?->isActive()) {
            return response()->json(['message' => self::SUBSCRIPTION_INACTIVE_MESSAGE], 422);
        }

        $bot->update([
            'is_active' => $activating,
            'banned_at' => $activating ? null : ($isSuperadmin ? now() : $bot->banned_at),
            'paused_at' => null,
        ]);

        return response()->json(['is_active' => $bot->is_active]);
    }

    /**
     * Bot'un önceden yüklediği özel bir maskot dosyası varsa siler
     * (hazır maskotlar dosya sisteminde değil, public asset olarak durur).
     */
    private function forgetUploadedMascot(Bot $bot): void
    {
        if ($bot->mascot_image && ! str_starts_with($bot->mascot_image, 'preset:')) {
            FileStorage::media()->delete($bot->mascot_image);
        }
    }
}
