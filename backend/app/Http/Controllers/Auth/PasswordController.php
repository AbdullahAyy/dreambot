<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     *
     * Google ile kayıt olup hiç kendi şifresini belirlememiş kullanıcılar
     * (bkz. User::hasUsablePassword()) bilmedikleri rastgele bir hash'i
     * doğrulamak zorunda kalmasın diye "current_password" kontrolü sadece
     * kullanıcının gerçekten bildiği bir şifresi varsa uygulanır — aksi
     * halde bu akış onlar için asla geçilemez bir kilide dönüşür.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $rules = ['password' => ['required', Password::defaults(), 'confirmed']];

        if ($user->hasUsablePassword()) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $validated = $request->validateWithBag('updatePassword', $rules);

        // password_set_at kasıtlı olarak Fillable dışında (role/client_id ile
        // aynı desen) — mass-assignment ile sessizce yok sayılmasın diye
        // doğrudan atanıyor.
        $user->password = Hash::make($validated['password']);
        $user->password_set_at = now();
        $user->save();

        return back()->with('status', 'password-updated');
    }
}
