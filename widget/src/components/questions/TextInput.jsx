import { useState } from 'react'
import { DEFAULT_THEME_COLOR } from '../../utils/color'

export default function TextInput({ themeColor, disabled, onAnswer, strings }) {
  const [value, setValue] = useState('')
  const color = themeColor || DEFAULT_THEME_COLOR

  function submit() {
    if (!value.trim()) return
    onAnswer(value.trim())
  }

  return (
    <div className="space-y-3">
      <textarea
        rows={3}
        value={value}
        disabled={disabled}
        onChange={(e) => setValue(e.target.value)}
        placeholder={strings.answer_placeholder}
        className="w-full resize-none rounded-xl border border-[var(--w-border)] bg-[var(--w-surface)] px-3.5 py-2.5 text-sm text-[var(--w-text)] shadow-sm transition-colors placeholder:text-[var(--w-text-faint)] focus:bg-[var(--w-surface-hover)] focus:outline-none focus:ring-2"
        style={{ '--tw-ring-color': color }}
      />
      <button
        type="button"
        disabled={disabled || !value.trim()}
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
