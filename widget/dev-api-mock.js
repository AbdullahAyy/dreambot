/**
 * SADECE GELİŞTİRME İÇİN: `npm run dev` sırasında /api/v1/* isteklerini
 * backend olmadan test edebilmek için sahte yanıtlar döner. Faz 4'te gerçek
 * backend hazır olunca bu dosya ve vite.config.js'teki kullanımı kaldırılabilir.
 * `vite build` (production) bu dosyayı hiç yüklemez.
 */

// Gerçek backend'deki `translations` tablosunun İngilizce karşılıklarını
// taklit eder — widget'ın locale bazlı strings mekanizmasını mock modunda da
// test edebilmek için (bkz. src/utils/strings.js DEFAULT_STRINGS = Türkçe).
const MOCK_STRINGS_EN = {
  open_chat: 'Open chat',
  close: 'Close',
  usually_replies: 'Usually replies instantly',
  question_progress: 'Question {current} of {total}',
  answer_placeholder: 'Type your answer…',
  email_placeholder: 'you@example.com',
  email_invalid: 'Please enter a valid email address.',
  back: 'Back',
  send: 'Send',
  continue: 'Continue',
  thanks_title: 'Thank you!',
  thanks_body: "We've received your info and will email you a personalized offer shortly.",
  empty_flow: 'No question flow has been set up for this chatbot yet.',
  error_generic: 'Something went wrong, please try again later.',
}

const MOCK_QUESTIONS = [
  {
    id: 1,
    order: 1,
    question_text: 'Hangi hizmetle ilgileniyorsunuz?',
    type: 'single_choice',
    options: ['Web Sitesi', 'Mobil Uygulama', 'Danışmanlık'],
  },
  {
    id: 2,
    order: 2,
    question_text: 'Bütçe aralığınız nedir?',
    type: 'single_choice',
    options: ['0-10.000', '10.000-50.000', 'Diğer (Kendiniz girin)'],
  },
  {
    id: 3,
    order: 3,
    question_text: 'İlgilendiğiniz ek özellikler (varsa)',
    type: 'multi_choice',
    options: ['SEO', 'E-ticaret', 'Çoklu dil', 'Diğer (Kendiniz girin)'],
  },
  {
    id: 4,
    order: 4,
    question_text: 'Eklemek istediğiniz bir not var mı?',
    type: 'text',
    options: null,
  },
  {
    id: 5,
    order: 5,
    question_text: 'Teklifi göndereceğimiz e-posta adresiniz nedir?',
    type: 'email',
    options: null,
  },
]

export function devApiMockPlugin() {
  let sessionCounter = 0
  const sessionProgress = new Map()

  return {
    name: 'dev-api-mock',
    apply: 'serve',
    configureServer(server) {
      server.middlewares.use((req, res, next) => {
        if (!req.url.startsWith('/api/v1/')) return next()

        res.setHeader('Content-Type', 'application/json')

        if (req.method === 'GET' && /^\/api\/v1\/bots\//.test(req.url)) {
          const locale =
            new URL(req.url, 'http://localhost').searchParams.get('locale') === 'en' ? 'en' : 'tr'
          return res.end(
            JSON.stringify({
              name: 'Demo Bot',
              theme_color: '#7c5cfc',
              welcome_message:
                'Merhaba! Size özel bir teklif hazırlamak için birkaç soru soracağım.',
              mascot_image_url: null,
              product_name: 'NV Agent',
              position: 'bottom-right',
              auto_open_seconds: 0,
              locale,
              strings: locale === 'en' ? MOCK_STRINGS_EN : undefined,
            })
          )
        }

        if (req.method === 'POST' && req.url === '/api/v1/track') {
          res.statusCode = 204
          return res.end()
        }

        if (req.method === 'POST' && req.url === '/api/v1/sessions') {
          sessionCounter += 1
          sessionProgress.set(sessionCounter, 0)
          return res.end(
            JSON.stringify({
              session_id: sessionCounter,
              session_token: `mock-token-${sessionCounter}`,
              first_question: MOCK_QUESTIONS[0],
              total_questions: MOCK_QUESTIONS.length,
            })
          )
        }

        const answerMatch = req.url.match(/^\/api\/v1\/sessions\/(\d+)\/answers$/)
        if (req.method === 'POST' && answerMatch) {
          const sessionId = Number(answerMatch[1])
          const currentIndex = (sessionProgress.get(sessionId) ?? 0) + 1
          sessionProgress.set(sessionId, currentIndex)

          const nextQuestion = MOCK_QUESTIONS[currentIndex] ?? null
          return res.end(
            JSON.stringify({
              next_question: nextQuestion,
              progress: { current: currentIndex + 1, total: MOCK_QUESTIONS.length },
            })
          )
        }

        if (req.method === 'POST' && /^\/api\/v1\/sessions\/\d+\/complete$/.test(req.url)) {
          return res.end(JSON.stringify({ status: 'processing' }))
        }

        if (req.method === 'POST' && /^\/api\/v1\/sessions\/\d+\/abandon$/.test(req.url)) {
          res.statusCode = 204
          return res.end()
        }

        next()
      })
    },
  }
}
