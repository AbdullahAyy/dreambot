import { useState } from 'react'
import { DEFAULT_THEME_COLOR } from '../../utils/color'

/**
 * "email" tipi soru — teklifin gönderileceği adresi toplar (bkz. docs/archive/roadmap.md
 * Faz 6 notu: her flow'da tam olarak bir e-posta sorusu olmalı).
 */
export default function EmailInput({ themeColor, disabled, onAnswer, strings }) {
  const [value, setValue] = useState('')
  const [touched, setTouched] = useState(false)
  const color = themeColor || DEFAULT_THEME_COLOR

  const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim())

  function submit() {
    if (disabled) return
    if (!isValid) {
      setTouched(true)
      return
    }
    onAnswer(value.trim())
  }

  return (
    <div className="space-y-3">
      <input
        type="email"
        inputMode="email"
        autoComplete="email"
        value={value}
        disabled={disabled}
        onChange={(e) => setValue(e.target.value)}
        onBlur={() => setTouched(true)}
        onKeyDown={(e) => e.key === 'Enter' && submit()}
        placeholder={strings.email_placeholder}
        className="w-full rounded-xl border border-[var(--w-border)] bg-[var(--w-surface)] px-3.5 py-2.5 text-sm text-[var(--w-text)] shadow-sm transition-colors placeholder:text-[var(--w-text-faint)] focus:bg-[var(--w-surface-hover)] focus:outline-none focus:ring-2"
        style={{ '--tw-ring-color': color }}
      />
      {touched && !isValid && (
        <p className="text-xs text-rose-400">{strings.email_invalid}</p>
      )}
      <button
        type="button"
        disabled={disabled || !isValid}
        onClick={submit}
        className="flex w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm"
        style={{ backgroundColor: color }}
      >
        {strings.send}
        <svg viewBox="0 0 24 24" fill="none" className="h-4 w-4">
          <path
            d="M4 12h16m0 0l-6-6m6 6l-6 6"
            stroke="currentColor"
            strokeWidth={2}
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      </button>
    </div>
  )
}
