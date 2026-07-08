@props(['user', 'size' => 'md'])

@php
    $sizeClasses = match ($size) {
        'sm' => 'h-8 w-8',
        'md' => 'h-10 w-10',
        'lg' => 'h-16 w-16',
        'xl' => 'h-20 w-20',
        default => 'h-10 w-10',
    };

    $url = $user?->avatar_url;
@endphp

@if ($url)
    <img
        src="{{ $url }}"
        alt="{{ $user->name }}"
        {{ $attributes->merge(['class' => "$sizeClasses shrink-0 rounded-full object-cover"]) }}
    >
@else
    {{-- Avatar seçilmemiş: Facebook'taki gibi gri, boş bir silüet göster --}}
    <span {{ $attributes->merge(['class' => "$sizeClasses shrink-0 flex items-center justify-center rounded-full bg-[var(--card2)] text-[var(--muted)]"]) }}>
        <i data-lucide="user" class="h-[55%] w-[55%]"></i>
    </span>
@endif
