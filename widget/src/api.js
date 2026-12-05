/**
 * Backend API istemcisi.
 *
 * Bu dosya, Faz 4'te backend'de implemente edilecek /api/v1/* sözleşmesini
 * tanımlar. Faz 3 bu sözleşmeye göre yazıldı; Faz 4 buradaki request/response
 * şekillerini birebir karşılamalı (bkz. docs/archive/roadmap.md — Faz 3/4 API sözleşmesi notu).
 */

import { detectLocale } from './utils/locale'

const BASE_URL = import.meta.env.VITE_API_BASE_URL ?? ''

async function request(path, options) {
  const response = await fetch(`${BASE_URL}${path}`, options)

  if (!response.ok) {
    throw new Error(`API hatası (${response.status}): ${path}`)
  }

  const contentType = response.headers.get('content-type') ?? ''
  return contentType.includes('application/json') ? response.json() : null
}

function postJson(path, body) {
  return request(path, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body ?? {}),
  })
}

/**
 * Widget yüklenir yüklenmez (session açılmadan, kapalı bubble için) çağrılır —
 * kapalı durumun tema rengini/maskotunu göstermesi bu bilgiye ihtiyaç duyar.
 * `locale` ziyaretçinin tarayıcı diline göre gönderilir; backend `strings`
 * alanında o dile göre çözülmüş arayüz metinlerini döner.
 * GET /api/v1/bots/{public_key}?locale=tr|en →
 * { name, theme_color, welcome_message, mascot_image_url, locale, strings, product_name }
 */
export function getBotInfo(botPublicKey) {
  return request(`/api/v1/bots/${encodeURIComponent(botPublicKey)}?locale=${detectLocale()}`)
}

/**
 * Widget script'i yüklendiğinde (widget açılmasa bile) çağrılır.
 * POST /api/v1/track — { bot_public_key, page_url } → 204
 */
export function trackVisit(botPublicKey) {
  return postJson('/api/v1/track', {
    bot_public_key: botPublicKey,
    page_url: window.location.href,
  }).catch(() => {
    // Sessiz geç — tracking hatası widget'ın çalışmasını engellememeli.
  })
}

/**
 * Widget açıldığında (bubble'a tıklanınca) yeni bir oturum başlatır.
 * POST /api/v1/sessions — { bot_public_key, visitor_hash } →
 * {
 *   session_id: number,
 *   session_token: string,
 *   first_question: { id, order, question_text, type, options } | null,
 *   total_questions: number,
 * }
 * first_question null ise flow'da hiç soru yoktur (agency/client henüz eklememiştir).
 * Bot'un görsel bilgileri (tema/maskot) ayrıca getBotInfo() ile alınır.
 *
 * session_token: bu oturuma özel, tek seferlik dönen bir sır — session_id
 * sıralı/tahmin edilebilir olduğu için tek başına yetkilendirme sağlamıyor;
 * sonraki tüm oturum çağrılarında (answers/abandon/complete) zorunlu.
 */
export function startSession(botPublicKey, visitorHash) {
  return postJson('/api/v1/sessions', {
    bot_public_key: botPublicKey,
    visitor_hash: visitorHash,
  })
}

/**
 * Bir soruya verilen cevabı kaydeder.
 * POST /api/v1/sessions/{id}/answers — { session_token, question_id, answer_value } →
 * {
 *   next_question: { id, order, question_text, type, options } | null,
 *   progress: { current: number, total: number },
 * }
 * next_question null ise akış tamamlanmıştır, widget "tamamlandı" adımına geçmeli
 * (complete() çağrısı ayrıca yapılır).
 */
export function submitAnswer(sessionId, sessionToken, questionId, answerValue) {
  return postJson(`/api/v1/sessions/${sessionId}/answers`, {
    session_token: sessionToken,
    question_id: questionId,
    answer_value: answerValue,
  })
}

/**
 * "file" tipi bir soruya verilen cevabı gönderir — `submitAnswer`'dan
 * farklı olarak `multipart/form-data` kullanır (dosya ikili veri, JSON'a
 * gömülemez). `request()` bu isteği de aynı şekilde işler; tek fark
 * `Content-Type` header'ının elle SET EDİLMEMESİ — tarayıcı, FormData
 * body'si için gereken `boundary` değerini kendi ekler, biz elle
 * `multipart/form-data` yazarsak boundary eksik kalır ve backend isteği
 * parse edemez.
 */
export function submitFileAnswer(sessionId, sessionToken, questionId, file) {
  const formData = new FormData()
  formData.append('session_token', sessionToken)
  formData.append('question_id', questionId)
  formData.append('file', file)

  return request(`/api/v1/sessions/${sessionId}/answers`, {
    method: 'POST',
    body: formData,
  })
}

/**
 * Tüm sorular cevaplandığında çağrılır; backend'de ProcessOfferJob'ı tetikler (Faz 5).
 * POST /api/v1/sessions/{id}/complete — { session_token } → { status: 'processing' }
 */
export function completeSession(sessionId, sessionToken) {
  return postJson(`/api/v1/sessions/${sessionId}/complete`, {
    session_token: sessionToken,
  })
}

/**
 * Kullanıcı anketi bitirmeden sekmeyi/pencereyi kapatırsa gönderilir.
 * navigator.sendBeacon kullanır (fetch'in aksine sayfa kapanırken de garanti teslim
 * edilir); sendBeacon mevcut değilse fetch(keepalive) ile geri döner.
 * POST /api/v1/sessions/{id}/abandon — { session_token } → 204
 */
export function abandonSession(sessionId, sessionToken) {
  const url = `${BASE_URL}/api/v1/sessions/${sessionId}/abandon`
  const body = JSON.stringify({ session_token: sessionToken })

  if (navigator.sendBeacon) {
    const blob = new Blob([body], { type: 'application/json' })
    navigator.sendBeacon(url, blob)
    return
  }

  fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body,
    keepalive: true,
  }).catch(() => {})
}
