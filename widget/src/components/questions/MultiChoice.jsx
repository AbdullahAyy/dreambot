import { useState } from 'react'
import { DEFAULT_THEME_COLOR } from '../../utils/color'
import { isOtherOption } from '../../utils/otherOption'

export default function MultiChoice({ options, themeColor, disabled, onAnswer, strings }) {
  const [selected, setSelected] = useState([])
  const [otherText, setOtherText] = useState('')
  const color = themeColor || DEFAULT_THEME_COLOR
  const otherOption = options.find(isOtherOption)
  const otherChecked = otherOption ? selected.includes(otherOption) : false

  function toggle(option) {
    setSelected((current) =>
      current.includes(option) ? current.filter((o) => o !== option) : [...current, option]
    )
  }

  function submit() {
    // "Diğer" seçiliyse gönderilen listede yer tutucu etiket yerine
    // ziyaretçinin yazdığı gerçek metin yer alır.
    const value = otherOption
      ? selected.map((option) => (option === otherOption ? otherText.trim() : option))
      : selected

    onAnswer(value)
  }

  const canSubmit = selected.length > 0 && (!otherChecked || otherText.trim().length > 0)

  return (
    <div className="space-y-3">
      <div className="space-y-2">
        {options.map((option) => {
          const checked = selected.includes(option)
          return (
            <label
              key={option}
              className="flex cursor-pointer items-center gap-3 rounded-xl border bg-[var(--w-surface)] px-4 py-2.5 text-sm text-[var(--w-text-secondary)] shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md"
              style={{ borderColor: checked ? color : 'var(--w-border)' }}
            >
              <input
                type="checkbox"
                checked={checked}
                disabled={disabled}
                onChange={() => toggle(option)}
                className="sr-only"
              />
              <span
                className="flex h-[18px] w-[18px] shrink-0 items-center justify-center rounded-md border-2 transition-colors"
                style={{
                  borderColor: checked ? color : 'var(--w-border-strong)',
                  backgroundColor: checked ? color : 'transparent',
                }}
              >
                {checked && (
                  <svg viewBox="0 0 24 24" fill="none" className="h-3 w-3">
                    <path
                      d="M5 13l4 4L19 7"
                      stroke="white"
                      strokeWidth={3}
                      strokeLinecap="round"
                      strokeLinejoin="round"
                    />
                  </svg>
                )}
              </span>
              {option}
            </label>
          )
        })}
      </div>

      {otherChecked && (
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
      )}

      <button
        type="button"
        disabled={disabled || !canSubmit}
        onClick={submit}
        className="w-full rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm"
        style={{ backgroundColor: color }}
      >
        {strings.continue}
      </button>
    </div>
  )
}
