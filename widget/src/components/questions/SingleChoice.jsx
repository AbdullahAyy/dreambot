import { useState } from 'react'
import { DEFAULT_THEME_COLOR } from '../../utils/color'
import { isOtherOption } from '../../utils/otherOption'

export default function SingleChoice({ options, themeColor, disabled, onAnswer, strings }) {
  const [showOtherInput, setShowOtherInput] = useState(false)
  const [otherText, setOtherText] = useState('')
  const color = themeColor || DEFAULT_THEME_COLOR

  function selectOption(option) {
    if (isOtherOption(option)) {
      setShowOtherInput(true)
      return
    }
    onAnswer(option)
  }

  function submitOther() {
    if (!otherText.trim()) return
    onAnswer(otherText.trim())
  }

  if (showOtherInput) {
    return (
      <div className="space-y-3">
        <textarea
          rows={2}
          autoFocus
          value={otherText}
          disabled={disabled}
          onChange={(e) => setOtherText(e.target.value)}
          placeholder={strings.answer_placeholder}
          className="w-full resize-none rounded-xl border border-[var(--w-border)] bg-[var(--w-surface)] px-3.5 py-2.5 text-sm text-[var(--w-text)] shadow-sm transition-colors placeholder:text-[var(--w-text-faint)] focus:bg-[var(--w-surface-hover)] focus:outline-none focus:ring-2"
          style={{ '--tw-ring-color': color }}
        />
        <div className="flex gap-2">
          <button
            type="button"
            disabled={disabled}
            onClick={() => setShowOtherInput(false)}
            className="rounded-xl border border-[var(--w-border)] px-4 py-2.5 text-sm font-semibold text-[var(--w-text-secondary)] transition-colors hover:bg-[var(--w-surface)] disabled:cursor-not-allowed disabled:opacity-50"
          >
            {strings.back}
          </button>
          <button
            type="button"
            disabled={disabled || !otherText.trim()}
            onClick={submitOther}
            className="flex-1 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm"
            style={{ backgroundColor: color }}
          >
            {strings.send}
          </button>
        </div>
      </div>
    )
  }

  return (
    <div className="space-y-2">
      {options.map((option) => (
        <button
          key={option}
          type="button"
          disabled={disabled}
          onClick={() => selectOption(option)}
          className="group flex w-full items-center gap-3 rounded-xl border border-[var(--w-border)] bg-[var(--w-surface)] px-4 py-2.5 text-left text-sm text-[var(--w-text-secondary)] shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm"
          style={{ '--accent': color }}
        >
          <span className="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 border-[var(--w-border-strong)] transition-colors group-hover:[border-color:var(--accent)]">
            <span className="h-1.5 w-1.5 rounded-full bg-[var(--accent)] opacity-0 transition-opacity group-hover:opacity-100" />
          </span>
          <span className="transition-colors group-hover:[color:var(--accent)]">{option}</span>
        </button>
      ))}
    </div>
  )
}
