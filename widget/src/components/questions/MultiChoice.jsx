import { useState } from 'react'
import { DEFAULT_THEME_COLOR } from '../../utils/color'

export default function MultiChoice({ options, themeColor, disabled, onAnswer }) {
  const [selected, setSelected] = useState([])
  const color = themeColor || DEFAULT_THEME_COLOR

  function toggle(option) {
    setSelected((current) =>
      current.includes(option) ? current.filter((o) => o !== option) : [...current, option]
    )
  }

  return (
    <div className="space-y-3">
      <div className="space-y-2">
        {options.map((option) => {
          const checked = selected.includes(option)
          return (
            <label
              key={option}
              className="flex cursor-pointer items-center gap-3 rounded-xl border bg-white/5 px-4 py-2.5 text-sm text-slate-200 shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md"
              style={{ borderColor: checked ? color : 'rgba(255,255,255,0.1)' }}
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
                  borderColor: checked ? color : 'rgba(255,255,255,0.25)',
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
      <button
        type="button"
        disabled={disabled || selected.length === 0}
        onClick={() => onAnswer(selected)}
        className="w-full rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm"
        style={{ backgroundColor: color }}
      >
        Devam Et
      </button>
    </div>
  )
}
