const STORAGE_KEY = 'chatbot_visitor_hash'

/**
 * crypto.randomUUID() sadece "secure context"larda (HTTPS ya da localhost)
 * kullanılabilir — widget bir müşteri sitesine düz HTTP üzerinden (ya da
 * domain yerine IP ile) gömüldüğünde bu fonksiyon yoktur ve çağrıldığında
 * TypeError fırlatır. Burada güvenlik amaçlı değil, sadece ziyaretçiyi
 * eşleştirmek için kullanıldığından Math.random tabanlı bir üretim yeterli.
 */
function generateUuid() {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID()
  }

  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0
    const v = c === 'x' ? r : (r & 0x3) | 0x8
    return v.toString(16)
  })
}

/**
 * Aynı tarayıcıdan gelen tekrar ziyaretleri ilişkilendirebilmek için
 * localStorage'da kalıcı, rastgele bir ziyaretçi kimliği üretir/okur.
 * localStorage kullanılamıyorsa (gizli sekme kısıtlaması vb.) oturum
 * bazlı bir değere düşer.
 */
export function getVisitorHash() {
  try {
    let hash = window.localStorage.getItem(STORAGE_KEY)
    if (!hash) {
      hash = generateUuid()
      window.localStorage.setItem(STORAGE_KEY, hash)
    }
    return hash
  } catch {
    return generateUuid()
  }
}
