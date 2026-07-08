<section>
    <header>
        <h2 class="text-lg font-medium text-[var(--text)]">
            {{ $user->hasUsablePassword() ? __('Update Password') : __('Şifre belirle') }}
        </h2>

        <p class="mt-1 text-sm text-[var(--muted)]">
            @if ($user->hasUsablePassword())
                {{ __('Ensure your account is using a long, random password to stay secure.') }}
            @else
                {{ __('Google ile kayıt oldunuz, henüz kendi şifreniz yok. Bir şifre belirlerseniz e-posta/şifre ile de giriş yapabilirsiniz.') }}
            @endif
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        @if ($user->hasUsablePassword())
            <div>
                <x-input-label for="update_password_current_password" :value="__('Current Password')" />
                <x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full" autocomplete="current-password" />
                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
            </div>
        @endif

        <div>
            <x-input-label for="update_password_password" :value="__('New Password')" />
            <x-text-input id="update_password_password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-[var(--muted)]"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
