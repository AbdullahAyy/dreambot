<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Update the user's avatar: bir dosya yükleme, hazır avatarlardan birini
     * seçme ya da mevcut avatarı kaldırma (silüet placeholder'a dönme).
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'avatar_choice' => ['nullable', 'string', Rule::in(User::AVATAR_PRESETS)],
            'avatar_upload' => ['nullable', 'image', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        if ($request->boolean('remove_avatar')) {
            $this->forgetUploadedAvatar($user);
            $user->avatar = null;
        } elseif ($request->hasFile('avatar_upload')) {
            $this->forgetUploadedAvatar($user);
            $user->avatar = $request->file('avatar_upload')->store('avatars', FileStorage::mediaDiskName());
        } elseif (! empty($validated['avatar_choice'])) {
            $this->forgetUploadedAvatar($user);
            $user->avatar = 'preset:'.$validated['avatar_choice'];
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'avatar-updated');
    }

    /**
     * Kullanıcının önceden yüklediği özel bir avatar dosyası varsa siler
     * (hazır avatarlar dosya sisteminde değil, public asset olarak durur).
     */
    private function forgetUploadedAvatar(User $user): void
    {
        if ($user->avatar && ! str_starts_with($user->avatar, 'preset:')) {
            FileStorage::media()->delete($user->avatar);
        }
    }

    /**
     * Delete the user's account.
     *
     * Hiç kendi şifresini belirlememiş (Google ile kayıt olmuş) kullanıcılar
     * bilmedikleri bir şifreyi giremeyeceği için current_password kontrolü
     * sadece gerçek bir şifresi varsa uygulanır — aksi halde hesabını asla
     * kendi başına silemez (bkz. PasswordController::update).
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasUsablePassword()) {
            $request->validateWithBag('userDeletion', [
                'password' => ['required', 'current_password'],
            ]);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
