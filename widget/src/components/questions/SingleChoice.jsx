import { DEFAULT_THEME_COLOR } from '../../utils/color'

export default function SingleChoice({ options, themeColor, disabled, onAnswer }) {
  const color = themeColor || DEFAULT_THEME_COLOR

  return (
    <div className="space-y-2">
      {options.map((option) => (
        <button
          key={option}
          type="button"
          disabled={disabled}
          onClick={() => onAnswer(option)}
          className="group flex w-full items-center gap-3 rounded-xl border border-white/10 bg-white/5 px-4 py-2.5 text-left text-sm text-slate-200 shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm"
          style={{ '--accent': color }}
        >
          <span className="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 border-white/20 transition-colors group-hover:[border-color:var(--accent)]">
            <span className="h-1.5 w-1.5 rounded-full bg-[var(--accent)] opacity-0 transition-opacity group-hover:opacity-100" />
          </span>
          <span className="transition-colors group-hover:[color:var(--accent)]">{option}</span>
        </button>
      ))}
    </div>
  )
}
