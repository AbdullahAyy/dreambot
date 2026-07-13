@php
    $features = old('features', $plan->features ?? []);
@endphp
<div class="space-y-4" x-data="{ features: {{ Illuminate\Support\Js::from(count($features) ? $features : ['']) }} }">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="name" value="Plan Adı" />
            <x-text-input id="name" name="name" class="block w-full" :value="old('name', $plan->name ?? '')" required />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>
        <div>
            <x-input-label for="slug" value="Slug" />
            <x-text-input id="slug" name="slug" class="block w-full" :value="old('slug', $plan->slug ?? '')" required />
            <x-input-error :messages="$errors->get('slug')" class="mt-1.5" />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="monthly_price" value="Aylık Fiyat (₺)" />
            <x-text-input id="monthly_price" name="monthly_price" type="number" step="0.01" min="0" class="block w-full" :value="old('monthly_price', $plan->monthly_price ?? '')" required />
            <x-input-error :messages="$errors->get('monthly_price')" class="mt-1.5" />
        </div>
        <div>
            <x-input-label for="yearly_price" value="Yıllık Fiyat (₺)" />
            <x-text-input id="yearly_price" name="yearly_price" type="number" step="0.01" min="0" class="block w-full" :value="old('yearly_price', $plan->yearly_price ?? '')" required />
            <x-input-error :messages="$errors->get('yearly_price')" class="mt-1.5" />
        </div>
    </div>

    <div>
        <x-input-label value="Özellikler" />
        <div class="space-y-2">
            <template x-for="(feature, index) in features" :key="index">
                <div class="flex gap-2">
                    <input type="text" :name="`features[${index}]`" x-model="features[index]" placeholder="Özellik"
                        class="block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                    <button type="button" @click="features.splice(index, 1)" class="shrink-0 rounded-lg p-2 text-[var(--muted)] transition hover:bg-rose-500/10 hover:text-rose-500">
                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                    </button>
                </div>
            </template>
        </div>
        <button type="button" @click="features.push('')" class="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700">
            <i data-lucide="plus" class="h-4 w-4"></i> Özellik ekle
        </button>
        <x-input-error :messages="$errors->get('features')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label value="Erişim Yetkileri" />
        <p class="mt-0.5 text-xs text-[var(--muted)]">Bu planı kullanan müşteriler hangi özelliklere erişebilsin.</p>
        <div class="mt-2 space-y-2">
            @foreach (\App\Models\Plan::TOGGLEABLE_FEATURES as $key => $label)
                <label class="flex items-center gap-2 text-sm text-[var(--text)]">
                    <input type="checkbox" name="feature_flags[{{ $key }}]" value="1" class="rounded border-[var(--border-subtle)]"
                        @checked(old("feature_flags.{$key}", $plan->feature_flags[$key] ?? true))>
                    {{ $label }}
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('feature_flags')" class="mt-1.5" />
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="sort_order" value="Sıralama" />
            <x-text-input id="sort_order" name="sort_order" type="number" min="0" class="block w-full" :value="old('sort_order', $plan->sort_order ?? 0)" />
            <x-input-error :messages="$errors->get('sort_order')" class="mt-1.5" />
        </div>
        <div class="flex items-end pb-2.5">
            <label class="flex items-center gap-2 text-sm text-[var(--text)]">
                <input type="checkbox" name="is_active" value="1" class="rounded border-[var(--border-subtle)]" @checked(old('is_active', $plan->is_active ?? true))>
                Aktif (ajanslar bu planı seçebilir)
            </label>
        </div>
    </div>
</div>
