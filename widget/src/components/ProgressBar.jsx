import { DEFAULT_THEME_COLOR, shade } from '../utils/color'

/**
 * İlerleme çubuğu: "Soru 3/8" (Görev 3.2).
 */
export default function ProgressBar({ current, total, themeColor }) {
  const color = themeColor || DEFAULT_THEME_COLOR
  const percent = total > 0 ? Math.round((current / total) * 100) : 0

  return (
    <div>
      <div className="mb-1.5 flex items-center justify-between">
        <p className="text-xs font-medium text-slate-400">
          Soru {current}/{total}
        </p>
        <p className="text-xs font-semibold" style={{ color }}>
          %{percent}
        </p>
      </div>
      <div className="h-1.5 w-full overflow-hidden rounded-full bg-white/8">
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
