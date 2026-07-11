import { shade } from './color'

/**
 * Panelin açık/koyu tema paletleri. Değerler CSS custom property olarak
 * WidgetPanel'in kök elemanına basılır (bkz. resolveWidgetVars), tüm alt
 * component'ler (soru kartı, seçenek butonları, footer vb.) bunları
 * `var(--w-*)` üzerinden miras alır — tek bir yerden yönetilir.
 */
const THEME_PRESETS = {
  dark: {
    bg: '#14151f',
    bg2: '#0f1018',
    surface: 'rgba(255,255,255,0.05)',
    surfaceHover: 'rgba(255,255,255,0.08)',
    border: 'rgba(255,255,255,0.10)',
    borderStrong: 'rgba(255,255,255,0.22)',
    text: '#f1f5f9',
    textSecondary: '#e2e8f0',
    textMuted: '#94a3b8',
    textFaint: '#64748b',
  },
  light: {
    bg: '#ffffff',
    bg2: '#f8fafc',
    surface: 'rgba(15,23,42,0.045)',
    surfaceHover: 'rgba(15,23,42,0.08)',
    border: 'rgba(15,23,42,0.12)',
    borderStrong: 'rgba(15,23,42,0.28)',
    text: '#0f172a',
    textSecondary: '#1e293b',
    textMuted: '#64748b',
    textFaint: '#94a3b8',
  },
}

/** @returns {Record<string, string>} React inline `style` nesnesine spread edilecek CSS custom property'ler. */
export function resolveWidgetVars(bot) {
  const themeKey = bot?.widget_theme === 'light' ? 'light' : 'dark'
  const preset = THEME_PRESETS[themeKey]
  const customBg = bot?.widget_bg_color

  return {
    '--w-bg': customBg || preset.bg,
    '--w-bg2': customBg ? shade(customBg, themeKey === 'light' ? -4 : -10) : preset.bg2,
    '--w-surface': preset.surface,
    '--w-surface-hover': preset.surfaceHover,
    '--w-border': preset.border,
    '--w-border-strong': preset.borderStrong,
    '--w-text': preset.text,
    '--w-text-secondary': preset.textSecondary,
    '--w-text-muted': preset.textMuted,
    '--w-text-faint': preset.textFaint,
  }
}
