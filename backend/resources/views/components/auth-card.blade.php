<div class="flex min-h-screen flex-col items-center justify-center bg-[var(--page)] px-6 py-12">
    <a href="/" class="mb-6 flex items-center gap-3">
        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500 text-white shadow-sm shadow-brand-200">
            <i data-lucide="message-circle" class="h-5 w-5"></i>
        </div>
        <span class="text-sm font-bold text-[var(--text)]">{{ config('app.name') }}</span>
    </a>

    <div class="w-full max-w-sm rounded-2xl bg-[var(--card)] p-6 shadow-sm shadow-black/10">
        {{ $slot }}
    </div>
</div>
