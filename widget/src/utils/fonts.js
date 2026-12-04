/**
 * Panelde seçilebilecek hazır font listesi — backend'deki
 * `Bot::WIDGET_FONTS` ile anahtar (key) bazında birebir aynı tutulmalı.
 * `googleFont` doluysa widget mount olurken bir kez Google Fonts'tan
 * dinamik olarak yüklenir (bkz. loadGoogleFont); 'system' hiç ağ isteği
 * yapmaz.
 */
export const FONT_OPTIONS = {
  system: {
    label: 'Sistem Fontu',
    family: 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
    googleFont: null,
  },
  inter: {
    label: 'Inter',
    family: "'Inter', sans-serif",
    googleFont: 'Inter:wght@400;500;600;700',
  },
  poppins: {
    label: 'Poppins',
    family: "'Poppins', sans-serif",
    googleFont: 'Poppins:wght@400;500;600;700',
  },
  roboto: {
    label: 'Roboto',
    family: "'Roboto', sans-serif",
    googleFont: 'Roboto:wght@400;500;700',
  },
  nunito: {
    label: 'Nunito',
    family: "'Nunito', sans-serif",
    googleFont: 'Nunito:wght@400;600;700',
  },
  montserrat: {
    label: 'Montserrat',
    family: "'Montserrat', sans-serif",
    googleFont: 'Montserrat:wght@400;500;600;700',
  },
  'plus-jakarta': {
    label: 'Plus Jakarta Sans',
    family: "'Plus Jakarta Sans', sans-serif",
    googleFont: 'Plus+Jakarta+Sans:wght@400;500;600;700',
  },
}

const DEFAULT_FONT_KEY = 'system'
const loadedFonts = new Set()

export function resolveFontFamily(fontKey) {
  return (FONT_OPTIONS[fontKey] ?? FONT_OPTIONS[DEFAULT_FONT_KEY]).family
}

/** Seçili font bir Google Font'sa, sayfaya bir kez `<link>` enjekte eder. */
export function loadGoogleFont(fontKey) {
  const option = FONT_OPTIONS[fontKey]
  if (!option?.googleFont || loadedFonts.has(fontKey)) {
    return
  }
  loadedFonts.add(fontKey)

  const link = document.createElement('link')
  link.rel = 'stylesheet'
  link.href = `https://fonts.googleapis.com/css2?family=${option.googleFont}&display=swap`
  document.head.appendChild(link)
}
