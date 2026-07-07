import { useCallback, useEffect, useRef, useState } from 'react'
import { abandonSession, completeSession, getBotInfo, startSession, submitAnswer } from '../api'
import { notifyParent, WIDGET_MESSAGE } from '../parentBridge'
import { getVisitorHash } from '../visitorHash'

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
  const completedRef = useRef(false)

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

  const answer = useCallback(
    async (value) => {
      if (!question || !sessionIdRef.current) return
      setStatus('submitting')

      try {
        const data = await submitAnswer(sessionIdRef.current, question.id, value)

        if (data.next_question) {
          setQuestion(data.next_question)
          setProgress(data.progress)
          setStatus('question')
        } else {
          completedRef.current = true
          await completeSession(sessionIdRef.current)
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
        abandonSession(sessionIdRef.current)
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
