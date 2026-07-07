import Bubble from './components/Bubble'
import StatusScreen from './components/StatusScreen'
import WidgetPanel from './components/WidgetPanel'
import { useWidgetSession } from './hooks/useWidgetSession'

function getBotPublicKeyFromUrl() {
  return new URLSearchParams(window.location.search).get('bot')
}

export default function App() {
  const botPublicKey = getBotPublicKeyFromUrl()
  const { status, bot, question, progress, open, close, answer } = useWidgetSession(botPublicKey)

  if (!botPublicKey) {
    return <StatusScreen variant="error" />
  }

  if (status === 'loading-bot') {
    return null
  }

  if (status === 'closed') {
    return (
      <Bubble themeColor={bot?.theme_color} mascotImageUrl={bot?.mascot_image_url} onClick={open} />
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
    />
  )
}
