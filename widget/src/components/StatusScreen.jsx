/**
 * 'starting' (yükleniyor), 'empty' (flow'da soru yok) ve 'error' durumları
 * için ortak, sade bir bilgi ekranı.
 */
import { DEFAULT_THEME_COLOR } from '../utils/color'

export default function StatusScreen({ variant, themeColor }) {
  const color = themeColor || DEFAULT_THEME_COLOR

  if (variant === 'starting') {
    return (
      <div className="flex flex-1 items-center justify-center bg-gradient-to-b from-[#14151f] to-[#0f1018]">
        <div
          className="h-7 w-7 animate-spin rounded-full border-[3px] border-white/10"
          style={{ borderTopColor: color }}
        />
      </div>
    )
  }

  if (variant === 'empty') {
    return (
      <div className="flex flex-1 flex-col items-center justify-center gap-3 bg-gradient-to-b from-[#14151f] to-[#0f1018] px-6 text-center">
        <div className="flex h-12 w-12 items-center justify-center rounded-full bg-white/8 text-slate-400">
          <svg viewBox="0 0 24 24" fill="none" className="h-6 w-6">
            <path
              d="M8 10h8M8 14h5M21 12c0 4.97-4.03 9-9 9-1.4 0-2.73-.32-3.9-.9L3 21l1.05-3.87A8.96 8.96 0 013 12c0-4.97 4.03-9 9-9s9 4.03 9 9z"
              stroke="currentColor"
              strokeWidth={1.6}
              strokeLinecap="round"
              strokeLinejoin="round"
            />
          </svg>
        </div>
        <p className="text-sm text-slate-400">Bu chatbot için henüz bir soru akışı hazırlanmadı.</p>
      </div>
    )
  }

  return (
    <div className="flex flex-1 flex-col items-center justify-center gap-3 bg-gradient-to-b from-[#14151f] to-[#0f1018] px-6 text-center">
      <div className="flex h-12 w-12 items-center justify-center rounded-full bg-rose-500/10 text-rose-400">
        <svg viewBox="0 0 24 24" fill="none" className="h-6 w-6">
          <path
            d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a1.5 1.5 0 001.29 2.25h17.78a1.5 1.5 0 001.29-2.25L13.71 3.86a1.5 1.5 0 00-2.42 0z"
            stroke="currentColor"
            strokeWidth={1.6}
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      </div>
      <p className="text-sm text-slate-400">
        Bir şeyler ters gitti, lütfen daha sonra tekrar deneyin.
      </p>
    </div>
  )
}
