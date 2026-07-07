@props(['value'])

<label {{ $attributes->merge(['class' => 'mb-1.5 block text-xs font-semibold text-[var(--muted)]']) }}>
    {{ $value ?? $slot }}
</label>
