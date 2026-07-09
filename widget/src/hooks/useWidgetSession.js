import { useCallback, useEffect, useRef, useState } from 'react'
import { abandonSession, completeSession, getBotInfo, startSession, submitAnswer } from '../api'
import { notifyParent, WIDGET_MESSAGE } from '../parentBridge'
import { getVisitorHash } from '../visitorHash'

const THANKS_AUTO_CLOSE_MS = 6000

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

  // Teşekkür ekranı gösterildikten belirli bir süre sonra widget kendiliğinden
  // kapanır (ziyaretçi elle kapatmazsa ekranda asılı kalmasın diye).
  useEffect(() => {
    if (status !== 'thanks') return

    const timer = setTimeout(() => {
      close()
    }, THANKS_AUTO_CLOSE_MS)

    return () => clearTimeout(timer)
  }, [status, close])

  const answer = useCallback(
    async (value) => {
      if (!question || !sessionIdRef.current) return
      setStatus('submitting')

      try {
        const data = await submitAnswer(sessionIdRef.current, sessionTokenRef.current, question.id, value)

        if (data.next_question) {
          setQuestion(data.next_question)
          setProgress(data.progress)
          setStatus('question')
        } else {
          completedRef.current = true
          await completeSession(sessionIdRef.current, sessionTokenRef.current)
          setStatus('thanks')
        }
      } catch {
        setStatus('error')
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
