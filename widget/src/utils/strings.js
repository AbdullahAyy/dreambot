// Backend'deki `translations` tablosuyla birebir aynı anahtarlar (bkz.
// 2026_07_09_151234_create_translations_table.php). Bot bilgisi henüz
// gelmemişse veya bir anahtar backend'de eksikse bu Türkçe varsayılanlara
// düşülür — widget hiçbir zaman boş/kırık bir metinle kalmaz.
export const DEFAULT_STRINGS = {
  open_chat: 'Sohbeti aç',
  close: 'Kapat',
  usually_replies: 'Genellikle hemen yanıtlar',
  question_progress: 'Soru {current}/{total}',
  answer_placeholder: 'Cevabınızı yazın…',
  email_placeholder: 'ornek@eposta.com',
  email_invalid: 'Lütfen geçerli bir e-posta adresi girin.',
  back: 'Geri',
  send: 'Gönder',
  continue: 'Devam Et',
  thanks_title: 'Teşekkürler!',
  thanks_body: 'Bilgileriniz alındı, size özel teklifimizi en kısa sürede e-posta ile ileteceğiz.',
  empty_flow: 'Bu chatbot için henüz bir soru akışı hazırlanmadı.',
  error_generic: 'Bir şeyler ters gitti, lütfen daha sonra tekrar deneyin.',
}

export function resolveStrings(bot) {
  return { ...DEFAULT_STRINGS, ...(bot?.strings ?? {}) }
}

/** "Soru {current}/{total}" şablonundaki yer tutucuları doldurur. */
export function formatTemplate(template, values) {
  return Object.entries(values).reduce(
    (text, [key, value]) => text.replaceAll(`{${key}}`, String(value)),
    template,
  )
}
