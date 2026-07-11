import { DEFAULT_THEME_COLOR, shade } from '../utils/color'
import { formatTemplate } from '../utils/strings'

/**
 * İlerleme çubuğu: "Soru 3/8" (Görev 3.2).
 */
export default function ProgressBar({ current, total, themeColor, strings, locale }) {
  const color = themeColor || DEFAULT_THEME_COLOR
  const percent = total > 0 ? Math.round((current / total) * 100) : 0
  // Türkçede yüzde işareti sayının önünde (%47), İngilizcede sonunda (47%) yazılır.
  const percentLabel = locale === 'en' ? `${percent}%` : `%${percent}`

  return (
    <div>
      <div className="mb-1.5 flex items-center justify-between">
        <p className="text-xs font-medium text-[var(--w-text-muted)]">
          {formatTemplate(strings.question_progress, { current, total })}
        </p>
        <p className="text-xs font-semibold" style={{ color }}>
          {percentLabel}
        </p>
      </div>
      <div className="h-1.5 w-full overflow-hidden rounded-full bg-[var(--w-surface)]">
        <div
          className="h-full rounded-full transition-all duration-300 ease-out"
          style={{
            width: `${percent}%`,
            background: `linear-gradient(90deg, ${shade(color, 10)}, ${shade(color, -10)})`,
          }}
        />
      </div>
    </div>
  )
}
