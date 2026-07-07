<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:border-[var(--border-subtle)] hover:bg-[var(--page)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 disabled:opacity-40']) }}>
    {{ $slot }}
</button>
