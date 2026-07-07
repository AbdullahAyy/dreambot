@php
    $priceTypeOptions = ['fixed' => 'Sabit fiyat', 'starting_from' => 'Başlangıç fiyatı', 'monthly' => 'Aylık'];
    $features = old('features', $package->features ?? []);
@endphp
<div class="space-y-4" x-data="{ features: {{ Illuminate\Support\Js::from(count($features) ? $features : ['']) }} }">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="name" value="Paket Adı" />
            <x-text-input id="name" name="name" class="block w-full" :value="old('name', $package->name ?? '')" required />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>
        <div>
            <x-input-label for="price" value="Fiyat (₺)" />
            <x-text-input id="price" name="price" type="number" step="0.01" min="0" class="block w-full" :value="old('price', $package->price ?? '')" required />
            <x-input-error :messages="$errors->get('price')" class="mt-1.5" />
        </div>
    </div>

    <div>
        <x-input-label for="price_type" value="Fiyat Tipi" />
        <select id="price_type" name="price_type"
            class="w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
            @foreach ($priceTypeOptions as $value => $label)
                <option value="{{ $value }}" @selected(old('price_type', $package->price_type ?? 'fixed') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('price_type')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="description" value="Açıklama" />
        <textarea id="description" name="description" rows="3"
            class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">{{ old('description', $package->description ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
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

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="delivery_time" value="Teslim Süresi" />
            <x-text-input id="delivery_time" name="delivery_time" class="block w-full" placeholder="Örn. 2 hafta" :value="old('delivery_time', $package->delivery_time ?? '')" />
            <x-input-error :messages="$errors->get('delivery_time')" class="mt-1.5" />
        </div>
        <div>
            <x-input-label for="target_audience" value="Hedef Kitle" />
            <x-text-input id="target_audience" name="target_audience" class="block w-full" placeholder="Örn. KOBİ'ler" :value="old('target_audience', $package->target_audience ?? '')" />
            <x-input-error :messages="$errors->get('target_audience')" class="mt-1.5" />
        </div>
    </div>
</div>
