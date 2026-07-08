<section>
    <header>
        <h2 class="text-lg font-medium text-[var(--text)]">
            {{ __('Profil Fotoğrafı') }}
        </h2>

        <p class="mt-1 text-sm text-[var(--muted)]">
            {{ __('Kendi fotoğrafınızı yükleyin ya da hazır avatarlardan birini seçin. Hiçbirini seçmezseniz varsayılan bir silüet gösterilir.') }}
        </p>
    </header>

    <form method="post" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div class="flex items-center gap-4">
            <x-avatar :user="$user" size="lg" />

            <div class="flex flex-col gap-2">
                <label class="inline-flex w-fit cursor-pointer items-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                    <i data-lucide="upload" class="h-4 w-4"></i> {{ __('Fotoğraf Yükle') }}
                    <input type="file" name="avatar_upload" accept="image/*" class="hidden" onchange="this.form.submit()">
                </label>

                @if ($user->avatar)
                    <button type="submit" name="remove_avatar" value="1"
                        class="inline-flex w-fit items-center gap-2 rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-medium text-[var(--muted)] transition hover:border-rose-500/40 hover:text-rose-400">
                        <i data-lucide="trash-2" class="h-4 w-4"></i> {{ __('Kaldır') }}
                    </button>
                @endif
            </div>
        </div>

        <x-input-error :messages="$errors->get('avatar_upload')" class="mt-1.5" />

        <div>
            <p class="mb-2 text-xs font-medium text-[var(--muted)]">{{ __('Ya da hazır avatarlardan birini seçin') }}</p>

            <div class="flex flex-wrap gap-3">
                @foreach (\App\Models\User::AVATAR_PRESETS as $preset)
                    <button
                        type="submit"
                        name="avatar_choice"
                        value="{{ $preset }}"
                        title="{{ __('Bu avatarı seç') }}"
                        class="h-14 w-14 shrink-0 overflow-hidden rounded-full transition hover:ring-2 hover:ring-brand-400/70 hover:ring-offset-2 hover:ring-offset-[var(--card)] {{ $user->avatar === 'preset:'.$preset ? 'ring-2 ring-brand-500 ring-offset-2 ring-offset-[var(--card)]' : '' }}"
                    >
                        <img src="{{ asset('images/avatars/'.$preset) }}" alt="{{ __('Hazır avatar') }}" class="h-full w-full object-cover">
                    </button>
                @endforeach
            </div>

            <x-input-error :messages="$errors->get('avatar_choice')" class="mt-1.5" />
        </div>

        @if (session('status') === 'avatar-updated')
            <p
                x-data="{ show: true }"
                x-show="show"
                x-transition
                x-init="setTimeout(() => show = false, 2000)"
                class="text-sm text-[var(--muted)]"
            >{{ __('Kaydedildi.') }}</p>
        @endif
    </form>
</section>
