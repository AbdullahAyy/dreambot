import Bubble from './components/Bubble'
import StatusScreen from './components/StatusScreen'
import WidgetPanel from './components/WidgetPanel'
import { useWidgetSession } from './hooks/useWidgetSession'
import { DEFAULT_STRINGS, resolveStrings } from './utils/strings'

function getBotPublicKeyFromUrl() {
  return new URLSearchParams(window.location.search).get('bot')
}

export default function App() {
  const botPublicKey = getBotPublicKeyFromUrl()
  const { status, bot, question, progress, open, close, answer } = useWidgetSession(botPublicKey)
  const strings = resolveStrings(bot)

  if (!botPublicKey) {
    return <StatusScreen variant="error" strings={DEFAULT_STRINGS} />
  }

  // 'loading-bot' (ilk yükleme) ya da bot bilgisi hiç alınamadan oluşan
  // 'error' (bot pasif/bulunamadı) durumunda hiçbir şey render edilmez —
  // aksi halde iframe hâlâ kapalı bubble boyutundayken içine sığmayan bir
  // hata paneli render edilip bozuk görünürdü (embed.js zaten bu durumda
  // iframe'i hiç oluşturmuyor, bu satır ek bir güvenlik katmanı).
  if (status === 'loading-bot' || (status === 'error' && !bot)) {
    return null
  }

  if (status === 'closed') {
    return (
      <Bubble
        themeColor={bot?.theme_color}
        mascotImageUrl={bot?.mascot_image_url}
        onClick={open}
        strings={strings}
      />
    )
  }

  return (
    <WidgetPanel
      status={status}
      bot={bot}
      question={question}
      progress={progress}
      onAnswer={answer}
      onClose={close}
      strings={strings}
      locale={bot?.locale ?? 'tr'}
    />
  )
}
