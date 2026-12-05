import { useEffect } from 'react'
import EmailInput from './questions/EmailInput'
import FileInput from './questions/FileInput'
import MultiChoice from './questions/MultiChoice'
import SingleChoice from './questions/SingleChoice'
import TextInput from './questions/TextInput'
import ProgressBar from './ProgressBar'
import StatusScreen from './StatusScreen'
import ThanksScreen from './ThanksScreen'
import { DEFAULT_THEME_COLOR, shade } from '../utils/color'
import { resolveWidgetVars } from '../utils/theme'
import { loadGoogleFont, resolveFontFamily } from '../utils/fonts'

/**
 * Açık durum: header (maskot + bot adı + kapat), ilerleme çubuğu ve soru
 * kartı (Görev 3.2). İçerik, durum makinesine (useWidgetSession) göre değişir.
 * Renk paleti (açık/koyu tema + özel arka plan) ve font, bot ayarlarına göre
 * CSS custom property'ler üzerinden bu kök elemanda uygulanır — alt
 * component'lerin hiçbiri kendi rengini bilmez, `var(--w-*)` üzerinden miras alır.
 */
export default function WidgetPanel({
  status,
  bot,
  question,
  progress,
  onAnswer,
  onClose,
  strings,
  locale,
}) {
  const color = bot?.theme_color || DEFAULT_THEME_COLOR
  const disabled = status === 'submitting'
  const widgetVars = resolveWidgetVars(bot)
  const fontFamily = resolveFontFamily(bot?.widget_font)

  useEffect(() => {
    loadGoogleFont(bot?.widget_font)
  }, [bot?.widget_font])

  return (
    <div
      className="widget-animate-in flex h-full w-full flex-col overflow-hidden rounded-3xl bg-[var(--w-bg)] shadow-[0_24px_60px_-12px_rgba(0,0,0,0.5)]"
      style={{ '--accent': color, ...widgetVars, fontFamily }}
    >
      <div
        className="relative flex items-center gap-3 overflow-hidden px-4 py-4"
        style={{ background: `linear-gradient(135deg, ${shade(color, 12)}, ${shade(color, -18)})` }}
      >
        <div className="pointer-events-none absolute -top-8 -right-6 h-24 w-24 rounded-full bg-white/10 blur-xl" />
        <div className="pointer-events-none absolute -bottom-10 left-10 h-20 w-20 rounded-full bg-white/10 blur-lg" />

        <div className="relative flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white/20 ring-2 ring-white/40">
          {bot?.mascot_image_url ? (
            <img src={bot.mascot_image_url} alt="" className="h-full w-full object-cover" />
          ) : (
            <svg viewBox="0 0 24 24" fill="none" className="h-5 w-5">
              <path
                d="M12 2C6.48 2 2 5.94 2 10.8c0 2.76 1.44 5.22 3.7 6.83-.12 1.14-.58 2.6-1.62 4.04a.5.5 0 00.52.78c2.34-.58 4.16-1.62 5.32-2.46.99.24 2.03.37 3.08.37 5.52 0 10-3.94 10-8.8S17.52 2 12 2z"
                fill="white"
              />
            </svg>
          )}
        </div>

        <div className="relative min-w-0 flex-1">
          <p className="truncate text-sm font-semibold text-white">{bot?.name ?? 'Sohbet'}</p>
          <p className="flex items-center gap-1.5 truncate text-xs text-white/75">
            <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-300" />
            {strings.usually_replies}
          </p>
        </div>

        <button
          type="button"
          onClick={onClose}
          aria-label={strings.close}
          className="relative rounded-full p-1.5 text-white/85 transition hover:bg-white/15 hover:text-white"
        >
          <svg viewBox="0 0 24 24" fill="none" className="h-5 w-5">
            <path
              d="M6 6l12 12M18 6L6 18"
              stroke="currentColor"
              strokeWidth={2}
              strokeLinecap="round"
            />
          </svg>
        </button>
      </div>

      {status === 'question' || status === 'submitting' ? (
        <div
          className="widget-scroll flex flex-1 flex-col gap-4 overflow-y-auto bg-gradient-to-b from-[var(--w-bg)] to-[var(--w-bg2)] p-4"
          style={{ '--accent': color }}
        >
          <ProgressBar
            current={progress.current}
            total={progress.total}
            themeColor={color}
            strings={strings}
            locale={locale}
          />

          <div className="rounded-2xl rounded-tl-sm border border-[var(--w-border)] bg-[var(--w-surface)] p-3.5">
            <p className="text-sm font-medium leading-relaxed text-[var(--w-text)]">
              {question?.question_text}
            </p>
          </div>

          <div className={disabled ? 'opacity-60 transition-opacity' : 'transition-opacity'}>
            {question?.type === 'single_choice' && (
              <SingleChoice
                options={question.options ?? []}
                themeColor={color}
                disabled={disabled}
                onAnswer={onAnswer}
                strings={strings}
              />
            )}
            {question?.type === 'multi_choice' && (
              <MultiChoice
                options={question.options ?? []}
                themeColor={color}
                disabled={disabled}
                onAnswer={onAnswer}
                strings={strings}
              />
            )}
            {question?.type === 'text' && (
              <TextInput
                themeColor={color}
                disabled={disabled}
                onAnswer={onAnswer}
                strings={strings}
              />
            )}
            {question?.type === 'email' && (
              <EmailInput
                themeColor={color}
                disabled={disabled}
                onAnswer={onAnswer}
                strings={strings}
              />
            )}
            {question?.type === 'file' && (
              <FileInput
                themeColor={color}
                disabled={disabled}
                onAnswer={onAnswer}
                strings={strings}
              />
            )}
          </div>
        </div>
      ) : status === 'thanks' ? (
        <ThanksScreen themeColor={color} strings={strings} />
      ) : (
        <StatusScreen variant={status} themeColor={color} strings={strings} />
      )}

      {bot?.product_name && (
        <div className="shrink-0 border-t border-[var(--w-border)] bg-[var(--w-bg)] py-2 text-center text-[10px] tracking-wide text-[var(--w-text-faint)]">
          Powered by{' '}
          <span className="font-semibold text-[var(--w-text-muted)]">{bot.product_name}</span>
        </div>
      )}
    </div>
  )
}
