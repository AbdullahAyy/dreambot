/**
 * iframe içindeki widget'tan üst sayfaya (embed.js'in oluşturduğu iframe'e) durum
 * bildirimi. targetOrigin olarak '*' kullanılıyor çünkü bu widget herhangi bir
 * müşteri domain'ine gömülebilir — build zamanında hedef origin bilinemez ve
 * kanaldan sadece hassas olmayan UI durum sinyalleri (aç/kapa) geçiyor.
 * Güvenlik, dinleyen tarafta (embed.js) event.source kontrolüyle sağlanıyor.
 */
export const WIDGET_MESSAGE = {
  OPEN: 'chatbot-widget:open',
  CLOSE: 'chatbot-widget:close',
}

export function notifyParent(type) {
  if (window.parent !== window) {
    window.parent.postMessage({ type }, '*')
  }
}
