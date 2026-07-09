import { DEFAULT_THEME_COLOR, shade, withAlpha } from '../utils/color'

/**
 * Kapalı durum: sağ alt köşede maskot ikonu + tema rengi (Görev 3.2).
 */
export default function Bubble({ themeColor, mascotImageUrl, onClick, strings }) {
  const color = themeColor || DEFAULT_THEME_COLOR

  return (
    <button
      type="button"
      onClick={onClick}
      aria-label={strings.open_chat}
      className="widget-animate-in group relative flex h-full w-full items-center justify-center rounded-full text-white transition-all duration-200 hover:-translate-y-0.5 hover:scale-105 active:scale-95"
      style={{
        background: `linear-gradient(135deg, ${shade(color, 18)}, ${shade(color, -12)})`,
        boxShadow: `0 10px 24px -6px ${withAlpha(color, 0.55)}, 0 2px 8px rgba(0,0,0,0.12)`,
      }}
    >
      <span className="absolute inset-0 rounded-full bg-white/0 transition-colors duration-200 group-hover:bg-white/10" />

      {mascotImageUrl ? (
        <img src={mascotImageUrl} alt="" className="h-full w-full rounded-full object-cover" />
      ) : (
        <svg viewBox="0 0 24 24" fill="none" className="relative h-7 w-7">
          <path
            d="M12 2C6.48 2 2 5.94 2 10.8c0 2.76 1.44 5.22 3.7 6.83-.12 1.14-.58 2.6-1.62 4.04a.5.5 0 00.52.78c2.34-.58 4.16-1.62 5.32-2.46.99.24 2.03.37 3.08.37 5.52 0 10-3.94 10-8.8S17.52 2 12 2z"
            fill="white"
          />
          <circle cx="8.2" cy="10.7" r="1.15" fill={color} />
          <circle cx="12" cy="10.7" r="1.15" fill={color} />
          <circle cx="15.8" cy="10.7" r="1.15" fill={color} />
        </svg>
      )}
    </button>
  )
}
