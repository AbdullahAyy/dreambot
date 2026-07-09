// Ziyaretçinin tarayıcı dili Türkçe değilse İngilizce gösterilir (kullanıcı
// kararı — bkz. proje iyileştirme backlog'u "widget i18n" maddesi).
export function detectLocale() {
  const lang = typeof navigator !== 'undefined' ? navigator.language || '' : ''

  return lang.toLowerCase().startsWith('tr') ? 'tr' : 'en'
}
