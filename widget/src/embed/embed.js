/**
 * Müşteri sitesine eklenecek tek script (Görev 3.1 / 4.3):
 *   <script src=".../widget/v1/embed.js" data-bot-key="BOT_PUBLIC_KEY"></script>
 *
 * Sorumlulukları:
 *  - Sayfa ziyaretini backend'e bildirir (widget hiç açılmasa bile).
 *  - Widget uygulamasını (Faz 3'ün React app'i) bir iframe içinde host sayfaya enjekte eder.
 *  - iframe'den gelen postMessage sinyallerine göre iframe'in boyutunu değiştirir
 *    (kapalı: küçük yuvarlak bubble, açık: soru kartı boyutunda panel).
 *
 * iframe ile izole edilme kararı ve gerekçesi için bkz. docs/archive/roadmap.md — Faz 3 notu.
 */
;(function () {
  var API_BASE_URL = import.meta.env.VITE_API_BASE_URL ?? ''

  // Panel (açık) durumu WidgetPanel.jsx'in kendi kartıyla aynı radius'u
  // (rounded-3xl = 24px) kullanır ve arka planı WidgetPanel'in opak
  // arka planıyla (#14151f) aynı yapılır — sadece kapalı bubble'ın
  // transparanlığa ihtiyacı var (yuvarlak buton dışındaki köşeler sayfayı
  // göstermeli). iframe'i açıkken de transparent bırakmak, tarayıcının
  // border-radius kırpma sırasında kenarda çizdiği beyaz anti-aliasing
  // "fringe"i (özellikle koyu temada belirgin) ortaya çıkarıyordu.
  var OPEN_SIZE = {
    width: '380px',
    height: 'min(640px, 90vh)',
    borderRadius: '24px',
    background: '#14151f',
  }
  var CLOSED_SIZE = {
    width: '76px',
    height: '76px',
    borderRadius: '9999px',
    background: 'transparent',
  }

  // Müşteri script'i sitenin HER sayfasına koyduğunda (yaygın kurulum),
  // her sayfa geçişi embed.js'i sıfırdan çalıştırır — de-duplikasyon
  // olmadan bu, tek bir ziyaretçinin 3 sayfa gezmesini "3 site ziyareti"
  // olarak sayıp raporlardaki açılma oranını (widget_opened / site_visits)
  // yapay olarak düşürüyordu (paydası şişiyordu). sessionStorage bayrağı
  // aynı tarayıcı sekmesi/oturumu içindeki tekrar sayımı engelliyor —
  // sekme/tarayıcı kapanınca sıfırlanır, yeni bir ziyaret olarak sayılır.
  function hasTrackedThisSession(botKey) {
    try {
      return window.sessionStorage.getItem('chatbot_visit_tracked_' + botKey) === '1'
    } catch {
      return false
    }
  }

  function markTrackedThisSession(botKey) {
    try {
      window.sessionStorage.setItem('chatbot_visit_tracked_' + botKey, '1')
    } catch {
      // sessionStorage kullanılamıyorsa (gizli sekme kısıtlaması vb.)
      // sessizce geç — en kötü ihtimalle dedup atlanır, backend'deki
      // zaman penceresi bazlı ikinci savunma katmanı devreye girer.
    }
  }

  function getOrCreatePersistentVisitorId() {
    var STORAGE_KEY = 'chatbot_visitor_id'
    try {
      var id = window.localStorage.getItem(STORAGE_KEY)
      if (!id) {
        id =
          typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
            ? crypto.randomUUID()
            : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
                var r = (Math.random() * 16) | 0
                var v = c === 'x' ? r : (r & 0x3) | 0x8
                return v.toString(16)
              })
        window.localStorage.setItem(STORAGE_KEY, id)
      }
      return id
    } catch {
      return null
    }
  }

  function trackVisit(botKey) {
    if (hasTrackedThisSession(botKey)) {
      return
    }

    fetch(API_BASE_URL + '/api/v1/track', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        bot_public_key: botKey,
        page_url: window.location.href,
        visitor_hash: getOrCreatePersistentVisitorId(),
      }),
      keepalive: true,
    }).catch(function () {
      // Tracking hatası widget'ın açılmasını engellememeli.
    })

    markTrackedThisSession(botKey)
  }

  // Widget iframe'i sayfaya eklenmeden önce bot bilgisini alır: hem konumu
  // (sağ alt/sol alt zıplamasın diye) çözmek hem de bot pasifse/bulunamıyorsa
  // ("bots.is_active" false, origin uyuşmuyor vb. — bkz. ResolveBotFromPublicKey)
  // iframe'i baştan hiç oluşturmamak için. Aksi halde küçük bubble boyutundaki
  // iframe içine sığmayan bir hata paneli render edilip bozuk görünürdü.
  function fetchBotConfig(botKey) {
    return fetch(API_BASE_URL + '/api/v1/bots/' + encodeURIComponent(botKey))
      .then(function (res) {
        if (!res.ok) return null
        return res.json()
      })
      .catch(function () {
        return null
      })
  }

  function createIframe(botKey, widgetBaseUrl, position) {
    var iframe = document.createElement('iframe')
    iframe.src = widgetBaseUrl + '/index.html?bot=' + encodeURIComponent(botKey)
    iframe.title = 'Chatbot'
    iframe.setAttribute('allowtransparency', 'true')
    // allow-same-origin: widget'ın kendi origin'inde fetch/localStorage
    // kullanabilmesi için gerekli. allow-top-navigation kasıtlı olarak yok —
    // widget'ın CDN'i/build zinciri ele geçirilse bile ele geçirilmiş iframe
    // host sayfasını (window.top) başka bir adrese yönlendiremesin diye.
    iframe.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-forms allow-popups')

    var sideStyle = position === 'bottom-left' ? { left: '20px' } : { right: '20px' }

    Object.assign(
      iframe.style,
      CLOSED_SIZE,
      {
        position: 'fixed',
        bottom: '20px',
        zIndex: '2147483000',
        border: 'none',
        boxShadow: '0 10px 30px rgba(0,0,0,0.15)',
        transition: 'width .2s ease, height .2s ease, border-radius .2s ease, background .2s ease',
        colorScheme: 'dark',
      },
      sideStyle
    )

    return iframe
  }

  function init(scriptEl) {
    var botKey = scriptEl.getAttribute('data-bot-key')
    if (!botKey) {
      console.error('[ChatbotWidget] data-bot-key özniteliği eksik, widget yüklenemedi.')
      return
    }

    // embed.js ve widget'ın index.html'i aynı versiyonlu klasörden servis edilir
    // (örn. /widget/v1/embed.js ve /widget/v1/index.html) — bkz. Görev 3.4.
    var widgetBaseUrl = scriptEl.src.replace(/\/embed\.js(\?.*)?$/, '')

    trackVisit(botKey)

    // event.source kontrolü tek başına tarayıcı tarafından sahtelenemez, ama
    // widget'ın kendi iframe'i ileride ele geçirilirse (CDN/tedarik zinciri)
    // aynı browsing-context kimliği korunacağı için event.origin ile de
    // eşleştiriyoruz — savunma derinliği.
    var widgetOrigin
    try {
      widgetOrigin = new URL(widgetBaseUrl, window.location.href).origin
    } catch {
      widgetOrigin = null
    }

    fetchBotConfig(botKey).then(function (config) {
      if (!config) return // bot pasif, bulunamadı ya da origin uyuşmuyor — widget hiç gösterilmez

      var position = config.position === 'bottom-left' ? 'bottom-left' : 'bottom-right'
      var iframe = createIframe(botKey, widgetBaseUrl, position)
      document.body.appendChild(iframe)

      window.addEventListener('message', function (event) {
        if (event.source !== iframe.contentWindow) return
        if (widgetOrigin && event.origin !== widgetOrigin) return

        var data = event.data || {}
        if (data.type === 'chatbot-widget:open') {
          Object.assign(iframe.style, OPEN_SIZE)
        } else if (data.type === 'chatbot-widget:close') {
          Object.assign(iframe.style, CLOSED_SIZE)
        }
      })
    })
  }

  init(document.currentScript)
})()
