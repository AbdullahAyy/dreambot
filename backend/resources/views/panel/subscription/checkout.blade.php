<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Plan Seç</h2>
        <p class="text-xs text-[var(--muted)]">Bir plan ve ödeme dönemi seçin, iyzico'nun güvenli sayfasında kartınızı kaydedin</p>
    </x-slot>

    <div class="max-w-4xl">
        @include('panel.subscription._checkout-form', ['plans' => $plans, 'onboarding' => $onboarding, 'changeMode' => $changeMode ?? false])
    </div>
</x-app-layout>
