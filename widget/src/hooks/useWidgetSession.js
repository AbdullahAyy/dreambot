import { useCallback, useEffect, useRef, useState } from 'react'
import {
  abandonSession,
  completeSession,
  getBotInfo,
  startSession,
  submitAnswer,
  submitFileAnswer,
} from '../api'
import { notifyParent, WIDGET_MESSAGE } from '../parentBridge'
import { getVisitorHash } from '../visitorHash'

const IDLE_CLOSE_MS = 10000
// 'starting'/'submitting' hariç — bkz. hareketsizlik efekti üzerindeki not.
const AWAITING_USER_STATUSES = new Set(['question', 'empty', 'thanks', 'error'])

/**
 * Widget'ın durum makinesi:
 * loading-bot (ilk yüklenme) → closed → starting → question ⇄ submitting → thanks
 * (veya soru yoksa 'empty', bir istek başarısız olursa 'error').
 */
export function useWidgetSession(botPublicKey) {
  const [status, setStatus] = useState('loading-bot')
  const [bot, setBot] = useState(null)
  const [question, setQuestion] = useState(null)
  const [progress, setProgress] = useState({ current: 0, total: 0 })

  const sessionIdRef = useRef(null)
  const sessionTokenRef = useRef(null)
  const completedRef = useRef(false)
  const submittingRef = useRef(false)
  const statusRef = useRef(status)
  const autoOpenedRef = useRef(false)

  useEffect(() => {
    statusRef.current = status
  }, [status])

  // Kapalı bubble'ın tema rengini/maskotunu gösterebilmesi için, oturum
  // açılmadan önce bot bilgisini çek.
  useEffect(() => {
    let cancelled = false

    getBotInfo(botPublicKey)
      .then((data) => {
        if (cancelled) return
        setBot(data)
        setStatus('closed')
      })
      .catch(() => {
        if (!cancelled) setStatus('error')
      })

    return () => {
      cancelled = true
    }
  }, [botPublicKey])

  const open = useCallback(async () => {
    setStatus((current) => (current === 'closed' || current === 'error' ? 'starting' : current))
    notifyParent(WIDGET_MESSAGE.OPEN)

    try {
      const data = await startSession(botPublicKey, getVisitorHash())
      sessionIdRef.current = data.session_id
      sessionTokenRef.current = data.session_token

      if (data.first_question) {
        setQuestion(data.first_question)
        setProgress({ current: 1, total: data.total_questions })
        setStatus('question')
      } else {
        setStatus('empty')
      }
    } catch {
      setStatus('error')
    }
  }, [botPublicKey])

  const close = useCallback(() => {
    setStatus('closed')
    notifyParent(WIDGET_MESSAGE.CLOSE)
  }, [])

  // Bot ayarlarında bir gecikme tanımlıysa ve ziyaretçi hâlâ hiç etkileşime
  // girmediyse (kapalı + henüz oturum başlatılmadıysa) widget kendiliğinden
  // açılır. Ziyaretçi bu süre dolmadan manuel açar/kapatırsa tetiklenmez.
  useEffect(() => {
    if (!bot || autoOpenedRef.current) return

    const seconds = bot.auto_open_seconds
    if (!seconds || seconds <= 0) return

    const timer = setTimeout(() => {
      autoOpenedRef.current = true
      if (statusRef.current === 'closed' && !sessionIdRef.current) {
        open()
      }
    }, seconds * 1000)

    return () => clearTimeout(timer)
  }, [bot, open])

  // Panel açıkken ziyaretçi bir süre hiç etkileşimde bulunmazsa (tıklama,
  // yazma, kaydırma) widget kendiliğinden kapanır — ör. teşekkür ekranında
  // ya da bir soruda asılı kalmasın diye. Herhangi bir etkileşim süreyi sıfırlar.
  // 'starting'/'submitting' kasıtlı olarak hariç: bunlar sunucudan yanıt
  // beklenen geçici durumlar, ziyaretçinin "hareketsizliği" değil — o sırada
  // kapatırsak yanıt geldiğinde status güncellenip iframe küçük kalmışken
  // panel içeriği görünmez şekilde tutarsız bir hâlde kalır.
  useEffect(() => {
    if (!AWAITING_USER_STATUSES.has(status)) return

    let timer = setTimeout(close, IDLE_CLOSE_MS)
    const resetTimer = () => {
      clearTimeout(timer)
      timer = setTimeout(close, IDLE_CLOSE_MS)
    }

    const activityEvents = ['pointerdown', 'keydown', 'wheel']
    activityEvents.forEach((event) => document.addEventListener(event, resetTimer))

    return () => {
      clearTimeout(timer)
      activityEvents.forEach((event) => document.removeEventListener(event, resetTimer))
    }
  }, [status, close])

  const answer = useCallback(
    async (value) => {
      // submittingRef, React state güncellemesinin commit edilmesini
      // beklemeden senkron olarak set edilir — ekran klavyesinde tekrarlanan
      // Enter tuşu ya da hızlı çift tıklama gibi, `disabled` prop'unun henüz
      // yansımadığı bir anda gelen ikinci çağrının aynı soruyu iki kez
      // sunucuya göndermesini engeller.
      if (!question || !sessionIdRef.current || submittingRef.current) return
      submittingRef.current = true
      setStatus('submitting')

      try {
        const data =
          value instanceof File
            ? await submitFileAnswer(
                sessionIdRef.current,
                sessionTokenRef.current,
                question.id,
                value
              )
            : await submitAnswer(sessionIdRef.current, sessionTokenRef.current, question.id, value)

        if (data.next_question) {
          setQuestion(data.next_question)
          setProgress(data.progress)
          setStatus('question')
        } else {
          // completedRef, completeSession() BAŞARILI olduktan SONRA true
          // yapılır (öncesinde değil): completeSession ağ hatasıyla
          // başarısız olursa sunucu oturumu hiç tamamlanmış olarak
          // görmüyor — completedRef erken true yapılırsa, aşağıdaki
          // visibilitychange/pagehide fallback'i "zaten tamamlandı"
          // sanıp abandon beacon'ını hiç göndermez ve lead sunucuda
          // sonsuza kadar "açık" kalır.
          await completeSession(sessionIdRef.current, sessionTokenRef.current)
          completedRef.current = true
          setStatus('thanks')
        }
      } catch {
        setStatus('error')
      } finally {
        submittingRef.current = false
      }
    },
    [question]
  )

  useEffect(() => {
    function reportAbandonedIfUnfinished() {
      if (sessionIdRef.current && !completedRef.current) {
        abandonSession(sessionIdRef.current, sessionTokenRef.current)
      }
    }

    function handleVisibilityChange() {
      if (document.visibilityState === 'hidden') reportAbandonedIfUnfinished()
    }

    document.addEventListener('visibilitychange', handleVisibilityChange)
    window.addEventListener('pagehide', reportAbandonedIfUnfinished)

    return () => {
      document.removeEventListener('visibilitychange', handleVisibilityChange)
      window.removeEventListener('pagehide', reportAbandonedIfUnfinished)
    }
  }, [])

  return { status, bot, question, progress, open, close, answer }
}
