const STORAGE_KEY = 'chatbot_visitor_hash'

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
      hash = crypto.randomUUID()
      window.localStorage.setItem(STORAGE_KEY, hash)
    }
    return hash
  } catch {
    return crypto.randomUUID()
  }
}
