import { DEFAULT_THEME_COLOR, withAlpha } from '../utils/color'

/**
 * "Teşekkürler" ekranı — anket tamamlandığında (Görev 3.2).
 */
export default function ThanksScreen({ themeColor }) {
  const color = themeColor || DEFAULT_THEME_COLOR

  return (
    <div className="widget-animate-in flex flex-1 flex-col items-center justify-center gap-4 bg-gradient-to-b from-[#14151f] to-[#0f1018] px-6 text-center">
      <div
        className="flex h-16 w-16 items-center justify-center rounded-full text-white"
        style={{
          backgroundColor: color,
          boxShadow: `0 0 0 10px ${withAlpha(color, 0.12)}`,
        }}
      >
        <svg viewBox="0 0 24 24" fill="none" className="h-8 w-8">
          <path
            d="M5 13l4 4L19 7"
            stroke="currentColor"
            strokeWidth={2.5}
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      </div>
      <div>
        <p className="text-base font-semibold text-slate-100">Teşekkürler!</p>
        <p className="mt-1.5 text-sm leading-relaxed text-slate-400">
          Bilgileriniz alındı, size özel teklifimizi en kısa sürede e-posta ile ileteceğiz.
        </p>
      </div>
    </div>
  )
}
