import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import App from './App.jsx'

// Faz 2.7: DSN build sırasında sabitlenir; boşsa bu blok ve Sentry paketi
// derleme çıktısından tamamen düşer.
const SENTRY_DSN = import.meta.env.VITE_SENTRY_DSN
if (SENTRY_DSN) {
  import('./sentry.js').then(({ initSentry }) =>
    initSentry({
      dsn: SENTRY_DSN,
      botPublicKey: new URLSearchParams(window.location.search).get('bot'),
    })
  )
}

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <App />
  </StrictMode>
)
