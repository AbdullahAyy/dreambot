# AI Chatbot Teklif Sistemi — Claude Code Roadmap

## Karar Verilen Mimari (Özet)

| Katman | Teknoloji |
|---|---|
| Chatbot Widget (embed) | React + Vite (bundle, **iframe** ile izole — bkz. Faz 3 notu) |
| Panel (Ajans + Müşteri) | Laravel + Blade + Tailwind |
| Backend/API | Laravel |
| Veritabanı | MySQL |
| AI | Claude API (Messages API — Sonnet/Haiku) |
| Queue | Laravel Queue (database driver, sonra Redis) |
| Email | Laravel Mail (SMTP, sonra Resend/SES vs.) |
| Grafikler | Chart.js |

> Not: Tanıtım/kayıt sitesi (ajansların üye olduğu ana site) bu roadmap'in kapsamı dışında tutuldu — panelin kendisi Blade üzerinden yönetim + kayıt akışını da karşılayabilir. Ayrı bir Next.js pazarlama sitesi gerekiyorsa ayrı bir roadmap olarak ele alınmalı.

### ✅ Eski panel tasarımı uygulandı
Kullanıcı, referans olarak farklı bir SaaS projesinin (bir diyetisyen randevu/danışan takip
platformunun) tam Laravel kod tabanını `design-reference/` klasörüne yükledi (repo dışı,
`.gitignore`'da — sadece görsel referans, iş mantığı kopyalanmadı). O projeden şu tasarım
sistemi çıkarılıp Faz 0-2'de oluşturulan tüm panel view'larına uygulandı:

- **Renk paleti:** `brand` (emerald/yeşil, 50-900 tonları, ana ton `#10b981`) + `slate` nötrler — `tailwind.config.js`'e eklendi
- **Font:** Inter (Google Fonts)
- **İkonlar:** Lucide (CDN üzerinden, `lucide.createIcons()`)
- **Layout:** Sidebar (rol bazlı menü, `partials/sidebar.blade.php`) + sticky topbar + profil dropdown — `layouts/app.blade.php` içine, mevcut `$header`/`$slot` mekanizması korunarak uygulandı (diğer view'lar değişmeden çalışmaya devam etti)
- **Auth sayfaları:** login/register split-screen (sol: gradient marka paneli, sağ: form) — `layouts/guest.blade.php` artık çıplak bir kabuk, `partials/auth-brand-panel.blade.php` yeniden kullanılabilir
- **Paylaşılan component'ler restyle edildi** (`x-input-label`, `x-text-input`, `x-primary-button`, `x-secondary-button`, `x-danger-button`, `x-input-error`) — bu sayede onları kullanan tüm formlar (müşteri CRUD, bot ayarları, flow editörü, AI profil, hesap ayarları) otomatik olarak yeni görünümü aldı
- **Dark mode** altyapısı kuruldu (`localStorage` + `.dark` class + `resources/css/app.css`'teki override'lar) ama UI'da sadece tema anahtarı var, sistematik test edilmedi
- Kullanılmayan eski `layouts/navigation.blade.php` (top-nav, sidebar öncesi) silindi

44/44 test hâlâ geçiyor (görsel değişiklik davranışı bozmadı). Görsel doğrulama tarayıcıdan yapılmalı.

---

## FAZ 0 — Proje Kurulumu & Altyapı ✅ TAMAMLANDI

> **Ortam notu:** Lokal PHP (XAMPP) 8.0.30 ile sabit kaldı ve başka bir projede kullanıldığı için dokunulmadı.
> Bunun yerine **Docker Desktop** üzerinden, XAMPP'tan tamamen izole bir geliştirme ortamı kuruldu (Laravel Sail).
> Backend'e local'de PHP/Composer kurulu olmadan da çalışılabilir — tüm komutlar container içinden çalıştırılır.
> Port çakışmasını önlemek için `APP_PORT=8080` ve `FORWARD_DB_PORT=3307` kullanılıyor (XAMPP'ın 80/3306'sına dokunmuyor).

**Görev 0.1 — Repo yapısı** ✅
- [x] Monorepo yapısı kur: `/backend` (Laravel), `/widget` (React+Vite)
- [x] `.gitignore`, `README.md`, temel klasör yapısını oluştur
- [x] `package.json` (kök, workspace orkestrasyonu) — kök `composer.json` oluşturulmadı, gerçek `composer.json` `/backend` içinde `laravel new` ile geldi

**Görev 0.2 — Laravel kurulumu** ✅
- [x] Proje oluşturuldu — **Laravel 13** (PHP 8.0 ile hiçbir Laravel sürümü güncel güvenlik desteğine sahip olmadığı için, karar üzerine Docker ile **PHP 8.3** kullanıldı)
- [x] Docker/Sail kurulumu: `compose.yaml` (app + `mysql:8.4` + `mailpit`), app image `sail-8.3/app`
- [x] `.env` yapılandırması (MySQL, `MAIL_MAILER=smtp` → Mailpit, `QUEUE_CONNECTION=database`), `APP_LOCALE=tr`
- [x] Laravel Breeze kuruldu (**Blade** stack)
- [x] Queue jobs tablosu — ayrıca `queue:table` çalıştırmaya gerek kalmadı, Laravel 13'ün varsayılan migration'larında (`0001_01_01_000002_create_jobs_table`) zaten geliyor
- [x] Doğrulama: `php artisan migrate` (MySQL'e) başarılı, `http://localhost:8080` → HTTP 200

**Görev 0.3 — Widget projesi kurulumu** ✅
- [x] `npm create vite@latest widget -- --template react` (React 19, Vite 8)
- [x] **Tailwind v4** kurulumu — `@tailwindcss/vite` plugin'i ile (v4'te ayrı `tailwind.config.js`/postcss gerekmiyor, `@import "tailwindcss";` yeterli)
- [x] `vite-plugin-singlefile` ile build yapılandırıldı: `npm run build` → tek, self-contained `dist/index.html` (JS+CSS inline). embed.js (host sayfaya eklenecek loader) Faz 3'te ayrıca eklenecek

**Görev 0.4 — Ortam ve araçlar** ✅
- [x] Laravel Pint — Laravel 13'ün varsayılan kurulumunda hazır geliyor, doğrulandı (`./vendor/bin/pint --test` → 48 dosya PASS)
- [x] Widget lint/format: **oxlint** (ESLint yerine — güncel `npm create vite` şablonunun varsayılanı, Rust tabanlı/hızlı) + **Prettier** (formatlama için ayrıca eklendi, oxlint formatlama yapmıyor)
- [x] `/postman/AI-Chatbot-Teklif-Sistemi.postman_collection.json` — Faz 4'teki planlanan public API endpoint'leri için iskelet (endpoint'ler henüz implemente edilmedi)

---

## FAZ 1 — Veritabanı Şeması & Temel Modeller ✅ TAMAMLANDI

> **Önemli isim değişikliği:** Roadmap'teki `sessions` tablosu **`chat_sessions`** olarak
> adlandırıldı (aynı şekilde `session_answers` → `chat_session_answers`,
> `session_events` → `chat_session_events`). Sebep: Laravel'in kendi PHP oturum
> (web session) depolama tablosu da `sessions` adını kullanıyor
> (`0001_01_01_000000_create_users_table.php` migration'ı içinde geliyor) —
> isim çakışması olacaktı. Model sınıfı da karışıklığı önlemek için `ChatSession`.

**Görev 1.1 — Migration'lar** ✅
- [x] `agencies` (id, name, email, timestamps)
- [x] `users`'a eklendi: `agency_id` nullable, `client_id` nullable, `role` enum(agency_admin, client_user) — ayrı bir migration ile (`add_tenant_fields_to_users_table`), zaten migrate edilmiş `users` tablosu düzenlendiği için
- [x] `clients` (id, agency_id, company_name, website_url, sector, description, packages JSON, social_links JSON)
- [x] `bots` (id, client_id, name, public_key(unique), domain, is_active, mascot_image, theme_color, welcome_message)
- [x] `question_flows` (id, bot_id, version, is_active, timestamps)
- [x] `questions` (id, flow_id, order, question_text, type[single_choice/multi_choice/text], options JSON, next_logic JSON)
- [x] `chat_sessions` (id, bot_id, visitor_hash, ip_hash, started_at, completed_at, status[open/completed/abandoned], last_question_id) — `$timestamps = false` (started_at zaten bu işi görüyor)
- [x] `chat_session_answers` (id, chat_session_id, question_id, answer_value, answered_at) — `$timestamps = false`
- [x] `offers` (id, chat_session_id, ai_raw_response, offer_html, email_status enum[queued/sent/failed], sent_at, error_message, timestamps)
- [x] `site_visits` (id, bot_id, page_url, visited_at, visitor_hash) — `$timestamps = false`
- [x] `chat_session_events` (id, chat_session_id, event_type enum[...], meta JSON, created_at) — sadece created_at (`UPDATED_AT = null`)

**Görev 1.2 — Eloquent modelleri** ✅
- [x] Her tablo için Model + `#[Fillable]` attribute'ü (Laravel 13'ün yeni attribute-tabanlı konvansiyonu, `protected $fillable` yerine) + `casts()` metodu
- [x] İlişkiler: Agency hasMany Client/User, Client hasMany Bot/User, Bot hasMany QuestionFlow/ChatSession/SiteVisit, vs.
- [x] `Bot::activeFlow` — gerçek bir Eloquent **accessor** olarak (`Attribute::make(get: ...)`), `$bot->active_flow` şeklinde erişilir; en yüksek versiyonlu aktif flow'u döner

**Görev 1.3 — Multi-tenancy güvenliği** ✅
- [x] `BelongsToAgency` (Client için) / `BelongsToClient` (Bot için) global scope trait'leri — `app/Models/Concerns/`
- [x] `ClientPolicy`, `BotPolicy` — hem client_user hem agency_admin senaryoları için `owns()` mantığı (Client ilişkisi bilinçli olarak `withoutGlobalScopes()` ile okunuyor, aksi halde null===null güvenlik açığı oluşabilirdi)
- [x] `tests/Feature/MultiTenancyIsolationTest.php` — 4 test: client_user başka client'ın bot'unu ne query'de ne policy'de göremiyor; agency_admin sadece kendi ajansının bot'larını görüyor; client_user başka client'ın profilini göremiyor. **29/29 test PASS**

**Görev 1.4 — Seeder & Factory** ✅
- [x] AgencyFactory, ClientFactory, BotFactory, QuestionFlowFactory + UserFactory'e `agencyAdmin()`/`clientUser()` state'leri eklendi
- [x] `DemoSeeder`: 1 ajans + admin, 2 müşteri (Restoran, Emlak) + müşteri kullanıcıları, her müşteriye 1 bot + 3 soruluk örnek akış. `php artisan migrate:fresh --seed` ile doğrulandı.

> **⚠️ Faz 2 için not (bulundu, henüz çözülmedi):** Breeze'in varsayılan `/register`
> rotası (`RegisteredUserController`) `role`/`agency_id`/`client_id` alanlarını hiç
> set etmiyor. `role` sütunu `NOT NULL` ve default'suz olduğu için normalde hata
> beklenir, ama MySQL enum sütunlarında NOT NULL+default'suz durumda **strict modda
> bile sessizce ilk enum değerini** (`agency_admin`) atıyor — böylece agency_id'si
> NULL olan işlevsiz bir "agency_admin" hesabı oluşuyor (scope trait'leri bunu erişim
> sıfıra düşürerek güvenli tarafta tutuyor, ama kullanıcı deneyimi tamamen bozuk).
> Faz 2 Görev 2.1'de bu genel `/register` rotası devre dışı bırakılıp/özelleştirilip
> her kullanıcının bir agency_id ya da client_id ile oluşturulması zorunlu kılınmalı.

---

## FAZ 2 — Panel: Kimlik Doğrulama & Ajans/Müşteri Yönetimi (Blade) ✅ TAMAMLANDI

> **Tasarım giydirmesi tamamlandı** — bkz. dosya başındaki "Eski panel tasarımı uygulandı" notu.

**Görev 2.1 — Auth & Roller** ✅
- [x] Register akışı "Ajans Kaydı"na çevrildi: `RegisteredUserController` artık Agency + agency_admin User'ı tek transaction'da oluşturuyor (Faz 1'de bulunan boş-agency_id bug'ı çözüldü). Form'a "Ajans Adı" alanı eklendi.
- [x] Role bazlı middleware: `EnsureUserHasRole` (`role:agency_admin` / `role:client_user` alias'ı, `bootstrap/app.php`'de kayıtlı)
- [x] Route grupları: `/agency/*` (`role:agency_admin`), `/client/*` (`role:client_user`); `/dashboard` role'e göre otomatik yönlendiren bir dispatcher
- [x] `lang/tr.json` ile Breeze'in tüm auth/profil view'ları Türkçeleştirildi

**Görev 2.2 — Ajans paneli: Müşteri yönetimi** ✅
- [x] `Agency\ClientController` (resource): liste (Client'ın `BelongsToAgency` scope'u sayesinde otomatik ajans bazlı filtreleniyor), oluştur/düzenle/sil
- [x] Müşteri formu: şirket adı, sektör, website, açıklama, paketler (Alpine.js repeater), sosyal medya linkleri (instagram/facebook/twitter/linkedin)
- [x] Müşteri oluşturulurken aynı anda bir `client_user` hesabı da oluşturuluyor (yetkili adı/e-postası formda; geçici şifre otomatik üretilip ekranda bir kereliğine gösteriliyor)
- [x] `agency/clients/{client}/bots/create` — müşteriye bot atama/oluşturma ekranı

**Görev 2.3 — Bot ayarları ekranı** ✅
- [x] `BotController::edit/update` — hem agency_admin hem client_user erişebiliyor, yetki route middleware değil **BotPolicy** üzerinden kontrol ediliyor (bkz. Faz 1.3)
- [x] Maskot görseli yükleme (`Storage::disk('public')`, `storage:link` çalıştırıldı)
- [x] Tema rengi seçici + Alpine.js ile **canlı widget önizlemesi** (renk/mesaj/maskot anlık yansıyor)
- [x] Karşılama mesajı, domain, aktif/pasif alanları

**Görev 2.4 — Soru akışı (flow) editörü** ✅
- [x] ⚠️ **Şema eklemesi:** `chat_sessions` tablosuna `flow_id` kolonu eklendi (roadmap'in orijinal şemasında yoktu). Gerekçe: versiyonlamanın çalışabilmesi için bir oturumun *başladığı anda* hangi flow'a sabitlendiği kayıt altına alınmalı; aksi halde "eski session'lar etkilenmesin" garantisi verilemezdi.
- [x] Soru ekleme/düzenleme/silme + **Sortable.js ile drag & drop sıralama** (`npm install sortablejs`, `resources/js/app.js`'e eklendi, `POST flows/{flow}/questions/reorder`)
- [x] Soru tipi seçimi: tekli/çoklu seçim/serbest metin (Alpine.js ile dinamik form)
- [x] next_logic UI: her seçenek satırının yanında "sıradaki soru" dropdown'ı — `{seçenek_metni: sonraki_soru_id}` şeklinde saklanıyor
- [x] **Versiyonlama modeli (karar):** Aktif flow doğrudan düzenlenir. "Yeni Versiyon Yayınla" butonu: mevcut flow'u dondurur (`is_active=false`, ona pinlenmiş chat_sessions için olduğu gibi kalır), sorularını yeni bir flow'a (version+1, is_active=true) kopyalar. Feature testle doğrulandı.

**Görev 2.5 — AI bilgi girişi (müşteri profili)** ✅
- [x] ⚠️ **Şema eklemesi:** `clients` tablosuna `ai_tone` kolonu eklendi (roadmap'in orijinal şemasında yoktu, "ton/üslup tercihi" alanı için gerekliydi).
- [x] `ClientProfileController` — client_user'ın kendi iş tanımı/hizmet detayları (description), paketler/fiyatlar, ton tercihi (resmi/samimi/esprili/profesyonel) girdiği form
- [x] `OfferPromptBuilder`'ın kendisi kasıtlı olarak **yazılmadı** — bu Faz 5.2'de zaten listeleniyor. Faz 1-2'de kurulan şema (description, packages, sector, ai_tone) o servisin ihtiyaç duyacağı tüm alanları karşılıyor.

**Test kapsamı:** 44/44 test PASS (tenant izolasyonu, rol bazlı erişim, CRUD akışları, flow versiyonlama, policy kontrolleri).

---

## FAZ 3 — Chatbot Widget (React) ✅ TAMAMLANDI

> **Karar: iframe izolasyonu.** Widget host sitede `iframe` içinde çalışacak (Shadow DOM değil). Gerekçe: host sitenin CSS/JS'inden %100 izolasyon sağlar, üçüncü parti embed script'lerde endüstri standardı (Intercom/Drift vb.), host sayfa CSS'iyle çakışma riski sıfıra iner.

> ### ⚠️ Faz 4'ün birebir uygulaması gereken API sözleşmesi
> Faz 3, roadmap'te tam olarak tanımlanmamış birkaç noktayı netleştirmek zorunda kaldı
> (özellikle: kapalı bubble durumunun tema rengini/maskotunu session açmadan nereden
> alacağı). Faz 4 implementasyonu bu sözleşmeyi **birebir** karşılamalı, aksi halde
> widget çalışmaz. İstemci kodu: `widget/src/api.js`.
>
> - **`GET /api/v1/bots/{public_key}`** *(roadmap'te yoktu, eklendi)* — widget yüklenir
>   yüklenmez, session açılmadan önce çağrılır (kapalı bubble'ın tema rengi/maskotu bunu
>   bekler). Yanıt: `{ name, theme_color, welcome_message, mascot_image_url }`
> - **`POST /api/v1/sessions`** — İstek: `{ bot_public_key, visitor_hash }` (visitor_hash
>   widget'ta `crypto.randomUUID()` ile üretilip localStorage'da saklanıyor). Yanıt:
>   `{ session_id, first_question: {id, order, question_text, type, options} | null, total_questions }`
>   — `first_question: null` ise bot'un flow'unda hiç soru yok, widget "empty" ekranını gösterir.
> - **`POST /api/v1/sessions/{id}/answers`** — İstek: `{ question_id, answer_value }`
>   (`answer_value`: string / string / string[] — sırasıyla text, single_choice, multi_choice
>   için). Yanıt: `{ next_question: {...} | null, progress: { current, total } }` —
>   `next_question: null` ise akış bitmiştir, widget ardından `complete` çağrısını yapar.
> - **`POST /api/v1/sessions/{id}/complete`** — İstek: `{}`. Yanıt: `{ status: 'processing' }`.
> - **`POST /api/v1/sessions/{id}/abandon`** — İstek: `{}`, 204 döner. Widget bunu
>   `navigator.sendBeacon` ile gönderiyor (sayfa kapanırken bile teslim garantisi için).
> - **`POST /api/v1/track`** — İstek: `{ bot_public_key, page_url }`, 204 döner.
>
> Tüm endpoint'ler CORS ile widget'ın host edildiği origin'den (müşteri domain'inden
> farklı olabilir) erişilebilir olmalı — Faz 4.2'nin domain whitelist kontrolü bunun
> üstüne, `bot_public_key` + `Origin` header eşleşmesiyle kurulmalı.

**Görev 3.1 — Embed script** ✅
- [x] `embed.js`: tek script, `data-bot-key` ile bot tanımlıyor, IIFE formatında ayrı build hedefi (`vite.embed.config.js`) — **not:** IIFE şart, çünkü `document.currentScript` ES module script'lerde daima `null` döner
- [x] Widget'ı `iframe` olarak enjekte eden loader kodu; `iframe` src'si embed.js'in kendi `src`'inden türetiliyor (`.../v1/embed.js` → `.../v1/index.html`), ayrı bir config değeri gerekmiyor
- [x] `postMessage` protokolü: iframe → parent `chatbot-widget:open`/`chatbot-widget:close` sinyalleri, parent bu sinyallere göre iframe'i büyütüp küçültüyor. **Basitleştirme:** içerik yüksekliğine göre sürekli dinamik ayar yerine iki sabit boyut durumu (kapalı bubble / açık panel) kullanıldı — daha az kırılgan, çoğu gerçek chat widget'ının (Intercom vb.) tercih ettiği yaklaşım
- [x] Güvenlik: parent tarafta `event.source === iframe.contentWindow` kontrolü (targetOrigin `'*'` olmak zorunda çünkü hangi müşteri domain'ine gömüleceği build zamanında bilinmiyor; kanalda hassas veri yok)

**Görev 3.2 — Widget UI bileşenleri** ✅
- [x] Kapalı durum: `Bubble.jsx` — maskot veya varsayılan ikon + tema rengi
- [x] Açık durum: `WidgetPanel.jsx` — header (maskot+isim+kapat), `ProgressBar.jsx` ("Soru 3/8")
- [x] `SingleChoice.jsx` (tıkla-gönder), `MultiChoice.jsx` (checkbox+"Devam Et"), `TextInput.jsx` (textarea+"Gönder")
- [x] `ThanksScreen.jsx` + `StatusScreen.jsx` (yükleniyor/boş-flow/hata durumları için)

**Görev 3.3 — State yönetimi & API entegrasyonu** ✅
- [x] `useWidgetSession` hook'u durum makinesini yönetiyor: `loading-bot → closed → starting → question ⇄ submitting → thanks` (+ `empty`, `error`)
- [x] Widget açıldığında (bubble tıklanınca, sayfa yüklenince değil) `POST /sessions`
- [x] Her cevapta `POST /sessions/{id}/answers`
- [x] `visibilitychange` + `pagehide` ile terk edilme yakalanıyor → `sendBeacon` ile `abandon`
- [x] Akış bitince `POST /sessions/{id}/complete`
- [x] **Test notu:** Faz 4 backend'i henüz yok. `widget/dev-api-mock.js` (sadece `npm run dev`'de aktif, production build'e girmiyor) yukarıdaki sözleşmeye göre sahte yanıtlar veriyor. Manuel uçtan uca test için `widget/public/test-embed.html` — gerçek bir müşteri sitesi gibi `embed.js`'i içeriyor, tam bubble→soru akışı→teşekkürler döngüsünü tarayıcıda görsel olarak doğrulamak için kullanılabilir.

**Görev 3.4 — Build & dağıtım** ✅
- [x] İki ayrı build hedefi: `npm run build:app` (React app → tek `index.html`), `npm run build:embed` (embed.js → IIFE), `npm run build` ikisini sırayla çalıştırır
- [x] Versiyonlu çıktı: her ikisi de `widget/dist/v1/` altına düşüyor (`index.html` + `embed.js`) — CDN/statik hosting'e bu klasör olduğu gibi taşınabilir

---

## FAZ 4 — Backend API: Session & Event Tracking ✅ TAMAMLANDI

> **Bot çözümleme + origin kontrolü: iki middleware.** `ResolveBotFromPublicKey`
> (bot bilgisi/track/session başlatma — `public_key` route param'ından ya da
> `bot_public_key` body alanından bot'u bulur, `is_active=false` ise 404) ve
> `ResolveBotFromSession` (answers/abandon/complete — `{session}`'dan bot'u
> `$session->bot` ile bulur, session zaten var olduğu için bot pasife alınmış
> olsa bile devam eden oturumun bitirilebilmesine izin verir). İkisi de
> bulunan bot'u `App\Services\BotOriginGuard`'a verip domain/Origin
> eşleşmesini kontrol ettiriyor (`bot.domain` boşsa kontrol atlanıyor —
> geliştirme ortamında ve henüz domain girilmemiş bot'larda widget'ın
> çalışabilmesi için gerekli). Sonuç `$request->attributes` üzerinden
> controller'a taşınıyor, controller'lar tekrar sorgu atmıyor.
>
> **CORS için ayrıca bir şey yapılmadı** — Laravel'in `config/cors.php`
> yayımlanmamış varsayılan config'i zaten `paths => ['api/*']`,
> `allowed_origins => ['*']` içeriyor, bu da roadmap'in istediği "her
> origin'den erişilebilir" şartını karşılıyor.

**Görev 4.1 — API route'ları (public, widget için)** ✅
- [x] `GET /api/v1/bots/{public_key}` — `Api\V1\BotController@show`
- [x] `POST /api/v1/track` — `Api\V1\TrackController@store`, `site_visits`'e yazıyor
- [x] `POST /api/v1/sessions` — `Api\V1\SessionController@store`; `chat_sessions.flow_id` bot'un `active_flow`'una sabitleniyor; `widget_opened` + (varsa) `question_viewed` event'leri de burada yazılıyor
- [x] `POST /api/v1/sessions/{id}/answers` — `Api\V1\AnswerController@store`; cevabı kaydeder (`answer_value` array ise JSON string olarak), `question_answered` event'i yazar, `Question::nextQuestion()` ile sıradaki soruyu belirler (bkz. aşağıdaki next_logic notu), `{ next_question, progress }` döner
- [x] `POST /api/v1/sessions/{id}/abandon` / `.../complete` — `SessionController@abandon`/`@complete`; ikisi de idempotent (sadece `status=open` iken işler)
- [x] ⚠️ **`complete()` henüz `ProcessOfferJob` dispatch etmiyor** — o Job Faz 5'in kendi görevi (5.3); şu an sadece `status=completed` + `completed_at` set edilip widget'ın beklediği `{ status: 'processing' }` döndürülüyor. Faz 5'e başlarken bu endpoint'e job dispatch'i eklenmeli.
- [x] **`Question::nextQuestion($answerValue)`** (yeni model metodu): önce `next_logic`'te seçilen seçenek(ler) için bir eşleşme arar (single_choice: string, multi_choice: seçilen dizideki ilk eşleşen), bulamazsa flow'daki bir sonraki soruya (`order`'a göre) düşer, o da yoksa `null` (akış bitti) döner — text tipi sorularda `next_logic` hiç olmadığı için her zaman sıradaki soruya düşer

**Görev 4.2 — Rate limiting & güvenlik** ✅
- [x] `throttle:60,1` — `routes/api.php`'deki tüm `v1` grubuna uygulandı
- [x] `BotOriginGuard` + iki middleware (yukarıdaki not) — domain/Origin eşleşmesi
- [x] Honeypot: `POST /sessions` isteğinde opsiyonel `website` alanı — doluysa session hiç oluşturulmadan sahte bir başarı yanıtı dönülür (bot'a şüphelendirmemek için). Widget bu alanı hiç göndermediği için gerçek trafiği etkilemiyor.

**Görev 4.3 — Site ziyaret takibi** ✅
- [x] `TrackController` — `embed.js`'in zaten gönderdiği `{ bot_public_key, page_url }` isteğini `site_visits`'e yazıyor (widget/embed.js tarafında değişiklik gerekmedi, Faz 3'te zaten bu sözleşmeye göre yazılmıştı)

**Test kapsamı:** `tests/Feature/Api/WidgetApiTest.php` — 16 test (bot info + 404/inactive/origin-mismatch, session başlatma + boş flow, honeypot, next_logic dallanması + sıralı fallback, multi_choice JSON saklama, akışın bitişi, yabancı flow'a ait soru reddi, abandon/complete idempotency, track, rate limit). Backend toplam **60/60 test PASS**, Pint temiz.

**Doğrulama notu:** Playwright ile widget, gerçek Sail backend'ine karşı (mock kapatılıp `VITE_API_BASE_URL=http://localhost:8080` ile) uçtan uca test edildi — bubble açma, 3 soruluk demo akışı (single/multi/text), teşekkürler ekranına kadar tüm adımlar gerçek API üzerinden çalıştı.

---

## FAZ 5 — AI Entegrasyonu (Claude API) ✅ TAMAMLANDI

> **Yapılandırılmış JSON: system prompt'a "JSON döndür" yazmak değil, `output_config.format`
> (json_schema).** Roadmap'in orijinal planı Claude'u system prompt talimatıyla JSON'a
> yönlendirmeyi öneriyordu; bunun yerine Messages API'nin şema düzeyinde zorunlu kılan
> `output_config.format` özelliği kullanıldı (Sonnet 5 ve Haiku 4.5 ikisi de destekliyor).
> Bu, Görev 5.2'nin "beklenmedik formatta cevap" riskini büyük ölçüde ortadan kaldırdı —
> `ClaudeService` yine de savunma amaçlı `stop_reason=refusal` ve geçersiz-JSON kontrolü yapıyor.

**Görev 5.1 — Claude servis katmanı** ✅
- [x] `App\Services\ClaudeService` — Laravel `Http` facade ile `api.anthropic.com/v1/messages` çağrısı, `x-api-key`/`anthropic-version` header'ları
- [x] `config/claude.php` + `.env`'e `ANTHROPIC_API_KEY`, `ANTHROPIC_OFFER_MODEL`
- [x] Model seçimi: `claude.models.fast` (`claude-haiku-4-5`) / `claude.models.quality` (`claude-sonnet-5`, varsayılan) — `generateStructuredJson()`'a üçüncü parametre olarak tier verilip ezilebiliyor
- [x] `thinking` kasıtlı olarak kapatıldı (`{type: disabled}`) — bu yapılandırılmış tek-adımlı bir üretim, çok adımlı akıl yürütme değil; Sonnet 5'te `thinking` alanı boş bırakılırsa varsayılan olarak adaptive thinking devreye girip gecikme/maliyet ekliyor

**Görev 5.2 — Prompt oluşturma servisi** ✅
- [x] `App\Services\OfferPromptBuilder` — `buildSystemPrompt()` (şirket adı, sektör, açıklama, ton, paketler `Client` modelinden) + `buildUserMessage()` (soru-cevaplar, cevaplanma sırasına göre) + `jsonSchema()` (`{subject, body_html, price_range, recommended_package}`)
- [x] `ai_tone` enum değerleri (`resmi/samimi/esprili/profesyonel`) okunabilir Türkçe tanımlara eşleniyor
- [x] `answer_value` hem düz string (single_choice/text) hem JSON-encoded array (multi_choice) olabildiğinden, `json_decode` + `is_array` kontrolüyle ikisi de aynı kod yolunda doğru biçimde metne çevriliyor

**Görev 5.3 — Async job** ✅
- [x] `App\Jobs\ProcessOfferJob` (`ShouldQueue`, `tries=3`, `backoff=[10,30,60]`) — `SessionController::complete()`'tan dispatch ediliyor (Faz 4'te bilinçli olarak bırakılan açık uç burada kapatıldı)
- [x] Job: `ClaudeService` + `OfferPromptBuilder` → `offers` kaydı (`offer_html`, `ai_raw_response` ham JSON, `email_status='queued'`)
- [x] `failed()`: log + `offers.email_status='failed'` + `error_message` — admin bildirimi (Slack/e-posta) henüz yok, sadece log+DB
- [x] ⚠️ **E-posta gönderimi burada yok** — `email_status='queued'` bırakılıyor, gerçek gönderim Faz 6'nın (`SendOfferEmailJob`) işi

**Görev 5.4 — Test** ✅
- [x] `tests/Feature/ClaudeServiceTest.php` (4 test, `Http::fake()`) — request şekli, tier seçimi, refusal, geçersiz JSON
- [x] `tests/Feature/ProcessOfferJobTest.php` (3 test) — prompt içeriği doğrulama, offer oluşturma, `failed()` davranışı
- [x] Manuel kalite testi: 2 farklı sektör (emlak — profesyonel ton, anaokulu — samimi ton) gerçek API ile denendi; ton ayrımı, paket önerisi ve HTML biçimlendirmesi doğru çalıştı — test verileri sonrasında temizlendi

**Test kapsamı:** Backend toplam **67/67 test PASS**, Pint temiz.

---

## FAZ 6 — Email Gönderimi ✅ TAMAMLANDI

> ⚠️ **Şema/model eklemesi: `questions.type` enum'ına `email` eklendi.** Faz 6'ya
> başlarken bulunan boşluk: teklifi kime göndereceğimizi bilmemiz gerekiyordu ama
> roadmap'in orijinal soru tipleri (single_choice/multi_choice/text) ziyaretçiden
> hiçbir zaman iletişim bilgisi toplamıyordu. Çözüm: `email` ayrı bir soru tipi
> (widget'ta `EmailInput.jsx` — HTML5 email validasyonu, next_logic/options text
> ile aynı şekilde kullanılmıyor). **Her flow'da tam olarak bir `email` tipinde
> soru olmalı** — yoksa teklif üretilir ama gönderilemez (bkz. Görev 6.2).
> `DemoSeeder` ve widget'ın `dev-api-mock.js`'i bu soruyla güncellendi.
> `OfferPromptBuilder`, bu cevabı Claude'a gönderilen prompt'a dahil etmiyor
> (teklif içeriğiyle ilgisi yok, gereksiz PII).

**Görev 6.1 — Mail altyapısı** ✅
- [x] `App\Mail\OfferMail` — Claude'un ürettiği `ai_raw_response` JSON'ından `subject` alıp `envelope()`'a koyuyor, `offer_html`'i `content()` ile şablona geçiyor
- [x] `resources/views/emails/offer.blade.php` — bot'un `theme_color`/`mascot_image_url`'ine göre dinamik markalı e-posta şablonu (table-based, e-posta istemcileriyle uyumlu inline stil)
- [x] `App\Jobs\SendOfferEmailJob` (`ShouldQueue`, `tries=3`, `backoff=[10,30,60]`) — `ProcessOfferJob` offer'ı oluşturduktan sonra dispatch ediyor

**Görev 6.2 — Durum takibi** ✅
- [x] `offers.email_status`: gönderim başarılıysa `sent`+`sent_at`, alıcı adresi yoksa/geçersizse veya gönderim hatası olursa `failed`+`error_message`
- [x] `failed()` metodu: log + `email_status='failed'`
- [x] Alıcı e-posta adresi bulunamama durumu (`email` tipinde soru olmayan flow'lar) transient bir hata değil — tekrar denenmiyor, direkt `failed` işaretleniyor
- [x] Müşteri panelinde (`client.dashboard`) "Son Teklifler" listesi: durum rozeti (Gönderiliyor/Gönderildi/Gönderilemedi) + hata mesajı gösteriliyor

**Test kapsamı:** `ProcessOfferJobTest`'e e-posta senaryoları eklendi (gönderim başarılı, flow'da email sorusu yok) + yeni `SendOfferEmailJobTest` (4 test: başarılı gönderim, email sorusu yok, geçersiz email formatı, `failed()`). Backend toplam **72/72 test PASS**, Pint temiz.

**Doğrulama notu:** Gerçek Claude API + gerçek Mailpit'e karşı uçtan uca test edildi — `ProcessOfferJob` → `SendOfferEmailJob` zinciri çalıştırıldı, e-posta Mailpit'e ulaştı (marka renkli şablon, Claude'un ürettiği kişiselleştirilmiş Türkçe içerik, doğru alıcı adresi doğrulandı), sonra temizlendi.

---

## FAZ 7 — Raporlama & Analytics (Panel) ✅ TAMAMLANDI

> **`summaryForBots(array $botIds, ...)` — tekil bot değil, bot id dizisi.**
> Roadmap tek bir bot düşünüyordu, ama ajans karşılaştırma tablosunda bir
> müşterinin (teorik olarak) birden çok bot'unun toplamı gerekiyor. Tek bir
> metodu hem müşteri paneli (`[$bot->id]`) hem ajans paneli
> (`$client->bots->pluck('id')`) için kullanılabilir hale getirmek, ayrı bir
> "bot için" / "müşteri için" metodu çoğaltmaktan daha az kod tekrarı sağladı.
>
> **"Bu soruda kaç kişi ayrıldı": `session_events` yerine `chat_sessions.last_question_id`.**
> Roadmap bunu `session_events` üzerinden hesaplamayı öneriyordu, ama
> `abandoned` event'inin kendisi hangi soruda kalındığını taşımıyor —
> oturumun donduğu son soru zaten `chat_sessions.last_question_id`'de (Faz
> 4'ten beri) duruyor. `status='abandoned' AND last_question_id=X` sorgusu,
> event tablosunda ekstra bir join/parse yapmadan aynı sonucu daha basit
> veriyor. "Soruya ulaşan" (reached) sayısı için hâlâ
> `chat_session_events`'teki `question_viewed` event'i (`meta->question_id`
> JSON path sorgusu) kullanılıyor.

**Görev 7.1 — Aggregation servisleri** ✅
- [x] `App\Services\FunnelReportService::summaryForBots()` — site ziyareti, widget açılma (=oturum başlangıcı), tamamlanan/terk edilen/açık oturum sayıları + açılma/tamamlanma oranları
- [x] `questionFunnel()` — akıştaki her soru için: ulaşan (`question_viewed` event), cevaplayan (`chat_session_answers`), tam o soruda terk eden (`last_question_id` + `status=abandoned`) sayıları ve terk oranı
- [x] `answerDistribution()` — single/multi_choice sorularda seçenek başına seçilme sayısı (multi_choice'ta JSON-encoded array `answer_value` çözülüp her seçenek ayrı sayılıyor); text/email sorularda boş koleksiyon döner

**Görev 7.2 — Dashboard view'ları** ✅
- [x] `Agency\ReportController` + `agency/reports/index.blade.php` — ajansa bağlı tüm müşterilerin (Client'ın `BelongsToAgency` scope'u sayesinde otomatik izole) karşılaştırma tablosu
- [x] `ClientReportController` + `client/reports/index.blade.php` — kendi bot'unun stat kartları + Chart.js bar grafiği (huni: ziyaret → açılma → tamamlanma)
- [x] Soru bazlı bırakma tablosu (ulaşan/cevaplayan/terk eden/terk oranı) aynı sayfada
- [x] Her single/multi_choice soru için ayrı Chart.js pasta grafiği (cevap dağılımı)
- [x] Ortak `partials/report-date-filter.blade.php` (GET form, `from`/`to`) + `Concerns\ResolvesReportDateRange` trait (query param yoksa son 30 gün varsayılan) — iki controller'da da aynı mantık
- [x] Chart.js, mevcut Lucide CDN deseniyle tutarlı şekilde CDN üzerinden, sadece rapor sayfalarında `@push('scripts')` ile yükleniyor (global layout'a eklenmedi)
- [x] Sidebar'a her iki rol için de "Raporlar" linki eklendi

**Görev 7.3 — Performans** ✅
- [x] Migration: `chat_sessions(bot_id,status)`, `chat_sessions(bot_id,started_at)`, `chat_session_events(event_type,created_at)`, `site_visits(bot_id,visited_at)` composite index'leri (tekil `bot_id`/FK kolonları zaten InnoDB tarafından örtük indexli)
- [x] Cache stratejisi: `FunnelReportService`'in üç metodu da `Cache::remember` ile 5 dakika TTL, anahtar bot/soru id'leri + tarih aralığından üretiliyor (`CACHE_STORE=database`, testlerde `array`) — saatlik özet tablosu yerine bu MVP ölçeği için yeterli görüldü, manuel invalidation gerekmiyor (TTL kendiliğinden bayatlıyor)

**Test kapsamı:** `FunnelReportServiceTest` (5 test — özet/soru huni/cevap dağılımı hesaplama doğruluğu), `Agency\ReportsTest` (2 test — tenant izolasyonu, tarih filtresi), `ClientReportsTest` (2 test — bot'suz boş durum, bot'lu soru dökümü). Bu servis testleri için `ChatSessionFactory`, `ChatSessionEventFactory`, `ChatSessionAnswerFactory`, `SiteVisitFactory`, `QuestionFactory` eklendi (daha önce yoktu). Backend toplam **81/81 test PASS**, Pint temiz.

---

## FAZ 8 — Test, Güvenlik & Kalite ✅ TAMAMLANDI

> **Bulunan gerçek güvenlik açığı: AI çıktısı üzerinden dolaylı XSS.**
> `emails/offer.blade.php`, Claude'un ürettiği `body_html`'i `{!! !!}` ile
> (escape'siz) basıyordu. Bu alan, ziyaretçinin (kimliği doğrulanmamış)
> chatbot'a girdiği serbest metin cevaplarından beslenen bir prompt'un
> çıktısı — yani ziyaretçi teorik olarak Claude'u body_html içine
> `<script>`/`onerror=`/`javascript:` gibi içerik sızdırmaya çalışabilir.
> Çözüm: `App\Services\OfferHtmlSanitizer` (ezyang/htmlpurifier ile) —
> `ProcessOfferJob` artık `offer_html`'i kaydetmeden önce dar bir izin
> listesiyle (p, br, strong, b, em, i, ul, ol, li, a[href]) temizliyor. Ham
> AI çıktısı (`ai_raw_response`) denetim amaçlı değişmeden saklanmaya devam
> ediyor.
>
> **CSRF: mevcut tasarım zaten doğru, kod değişikliği gerekmedi.**
> `routes/api.php` sadece Laravel'in varsayılan `api` middleware grubunu
> (`throttle:60,1` + `SubstituteBindings`) alıyor — `web` grubundaki
> `VerifyCsrfToken`/session middleware'i hiç yok. `php artisan route:list`
> ile doğrulandı: widget public API'si zaten stateless ve CSRF token'sız,
> cross-origin embed senaryosu için doğru olan bu.
>
> **Sanctum eklenmedi.** Panel tamamen session-auth'lu Blade; token
> tüketen bir istemci (SPA/mobil app) yok — spekülatif altyapı kurmak
> yerine ihtiyaç çıktığında eklenmesi kararlaştırıldı.
>
> **Question/QuestionFlow'da örtük bir güvenlik açığı boşluğu bulundu (regresyon riski, aktif açık değil).**
> Bot/Client modellerinin aksine `Question`/`QuestionFlow` modellerinde
> `BelongsToClient`/`BelongsToAgency` global scope'u yok — route model
> binding *herhangi bir* client'ın sorusunu/akışını bulabiliyor, tek koruma
> controller'daki `$this->authorize('update', $flow->bot)` çağrısı. Bu
> çağrılar hâlihazırda doğru yazılmıştı (kod değişikliği gerekmedi), ama
> hiçbiri gerçek bir HTTP isteğiyle cross-tenant senaryoda test edilmemişti
> — yarın biri bu authorize satırını yanlışlıkla silerse hiçbir global scope
> bunu yakalamayacaktı. `QuestionAccessIsolationTest` bu boşluğu kapatıyor.

**Görev 8.1 — Multi-tenancy izolasyon testleri** ✅
- [x] `tests/Feature/QuestionAccessIsolationTest.php` (6 test): client_user başka bir client'ın flow'una soru ekleyemiyor/güncelleyemiyor/silemiyor/sıralayamıyor; başka bir client'ın flow'unu görüntüleyemiyor/yayınlayamıyor; agency_admin başka bir ajansın client'ının sorularını/flow'unu yönetemiyor
- [x] Mevcut `MultiTenancyIsolationTest`, `BotManagementTest`, `Agency\ClientManagementTest` zaten Bot/Client için bu kapsamı karşılıyordu (query scope + policy) — tekrar yazılmadı

**Görev 8.2 — Widget XSS/CSRF güvenlik kontrolü** ✅
- [x] `App\Services\OfferHtmlSanitizer` + `ProcessOfferJob` entegrasyonu (yukarıdaki not)
- [x] `ProcessOfferJobTest::test_process_offer_job_sanitizes_malicious_html_in_the_ai_response` — `<script>`, `onerror`, `onclick`, `javascript:` içeren bir AI yanıtının temizlendiğini, güvenli etiketlerin (`<strong>`) korunduğunu doğruluyor
- [x] CSRF: kod değişikliği gerekmedi (yukarıdaki not), `route:list` ile middleware zinciri doğrulandı

**Görev 8.3 — Panel-backend API auth (Sanctum)** — atlandı, yukarıdaki not

**Görev 8.4 — Load test** ✅ (tek seferlik manuel koşum, repoya araç eklenmedi)
- [x] HTTP burst: aynı IP'den art arda iki 40'lık eşzamanlı `POST /api/v1/sessions` patlaması — ilk 40 istek başarılı (200), sonraki tam 20'si başarılı + 20'si `429` (`throttle:60,1` limitini dakikada tam 60 istekte kapatarak doğru şekilde devreye giriyor, DoS'a karşı beklenen davranış). Hiçbir istek 500/timeout vermedi.
- [x] Queue drenajı: gerçek `SendOfferEmailJob` sınıfından 100 örnek (`database` queue connection'a) dispatch edilip `php artisan queue:work --stop-when-empty` ile drenaj edildi — **100/100 başarılı, 0 hata**, ~29 saniyede tamamlandı, Mailpit 100 mesaj aldı. Kuyruk hiçbir noktada tıkanmadı/birikmedi.
- [x] Not: gerçek `ProcessOfferJob` (Claude API çağrısı) kasıtlı olarak toplu test edilmedi — bu maliyetli bir dış API'yi tekrar tekrar çağırmak anlamına gelirdi; `database` queue driver'ın kendisinin ve worker mekanizmasının tıkanmadığı zaten `SendOfferEmailJob` ile kanıtlandı

**Görev 8.5 — E2E test** ✅
- [x] `widget/e2e/widget-flow.spec.js` (Playwright, `@playwright/test` devDependency olarak eklendi) — `test-embed.html`'i gerçek Sail backend'ine karşı (`VITE_API_BASE_URL=http://localhost:8080`) açar, bubble'a tıklar, single/multi/text sorularını cevaplar, "Teşekkürler!" ekranını doğrular
- [x] `widget/e2e/global-setup.mjs` + `seed-e2e-bot.php` — testten önce `docker exec`/tinker ile sabit `public_key`'li, idempotent (agency `cascadeOnDelete` ile temizlenip yeniden kurulan) bir test bot'u oluşturuyor; bu yüzden test Docker Sail'in ayakta olmasını gerektiriyor (Faz 4'ün manuel doğrulama önkoşuluyla aynı)
- [x] `test-embed.html`'e `?bot=` query param desteği eklendi (varsayılan hâlâ mock modundaki `demo-key`) — geriye dönük uyumlu
- [x] `npm run test:e2e` (widget/ içinde) — `npx playwright test`, ayrı bir port (5183) kullanıyor ki normal mock-modlu `npm run dev` (5173) ile çakışmasın
- [x] İlk koşumda geliştirme makinesinin `php artisan serve` dev sunucusu (tek/az sayıda worker) önceki yoğun load-test aktivitesinin ardından geçici olarak tıkandı — birkaç saniye sonra tekrar koşulduğunda ve ardından bir kez daha, sorunsuz geçti (2/2). Gerçek bir hata değil, dev sunucusunun sınırlı eşzamanlılığı; production'da bu Faz 9'un konusu.

**Test kapsamı:** Backend toplam **88/88 test PASS** (7 yeni: 6 `QuestionAccessIsolationTest` + 1 sanitization testi), Pint temiz. Widget: 1 Playwright E2E testi PASS.

---

## FAZ 9 — Deploy Hazırlığı (Hosting sonra netleşecek) ✅ TAMAMLANDI

**Görev 9.1 — `.env.example`** ✅
- [x] `backend/.env.example` zaten (önceki fazlardan) tüm gerçekten kullanılan değişkenleri içeriyordu — `grep -r "env("` ile karşılaştırıldı, tek fark `PHP_CLI_SERVER_WORKERS`'ın örnek dosyada bilinçli olarak yorum satırı bırakılması (opsiyonel, gerçek `.env`'de aktif). Ekstra olarak sona bir **"production'a geçerken"** kontrol listesi yorumu eklendi (`APP_ENV`/`APP_DEBUG`, gerçek `APP_KEY`, gerçek SMTP, zorunlu `ANTHROPIC_API_KEY`, queue worker gereksinimi).
- [x] `widget/.env.example` zaten tek kullanılan değişkeni (`VITE_API_BASE_URL`) doğru açıklıyordu — değişiklik gerekmedi.

**Görev 9.2 — CI pipeline taslağı** ✅
- [x] `.github/workflows/ci.yml` — iki job: **backend** (PHP 8.3 + MySQL 8.4 service container, Pint --test, migrate, `composer test`) ve **widget** (Node 20, `npm ci` kökten çalışıyor çünkü widget bir npm workspace — tek `package-lock.json` kökte —, oxlint, prettier --check, `npm run build`).
- [x] Widget job yazılırken bir format-check hatası bulundu ve düzeltildi: Playwright'ın `test-results/` klasörü prettier tarafından taranıyordu (widget'ın kendi `.gitignore`'ında yoktu, sadece kök `.gitignore`'da vardı — prettier kök `.gitignore`'ı okumuyor). `widget/.gitignore`'a eklendi. Ayrıca bu vesileyle önceden var olan 3 dosyadaki (`README.md`, `SingleChoice.jsx`, `color.js`) format sapması da `prettier --write` ile düzeltildi.
- [x] Gerçek bir GitHub remote'a push edilip tetiklenmedi (repo şu an sadece yerel) — "taslak" olarak isteneni karşılıyor, ilk push'ta çalışır durumda olacak şekilde yerel olarak doğrulandı (her iki job'ın komutları tek tek manuel çalıştırılıp geçtiği görüldü).

**Görev 9.3 — Queue worker (production notu)** ✅
> Şu an (`QUEUE_CONNECTION=database`) hiçbir ortamda sürekli çalışan bir worker
> yok — job'lar `jobs` tablosunda birikip bir `queue:work` çalıştırılana kadar
> bekliyor (bkz. Faz 8 load test notu). Production'da bu şart:
> - **Öneri: Supervisor ile `php artisan queue:work --tries=3 --backoff=10,30,60`.**
>   Mevcut ölçek (tek bot havuzu, ProcessOfferJob/SendOfferEmailJob gibi iki
>   hafif kuyruk) için Horizon'un ek karmaşıklığına (Redis zorunluluğu, ayrı bir
>   dashboard) gerek yok — Supervisor + `database` queue driver yeterli ve daha
>   az hareketli parça demek.
> - Örnek Supervisor programı (`/etc/supervisor/conf.d/chatbot-worker.conf`):
>   ```ini
>   [program:chatbot-worker]
>   process_name=%(program_name)s_%(process_num)02d
>   command=php /var/www/html/artisan queue:work --sleep=3 --tries=3 --max-time=3600
>   autostart=true
>   autorestart=true
>   stopwaitsecs=3600
>   numprocs=2
>   redirect_stderr=true
>   stdout_logfile=/var/www/html/storage/logs/worker.log
>   ```
> - `--max-time=3600` + `autorestart=true`: worker'ı saatte bir yeniden başlatıp
>   bellek sızıntısı riskini sıfırlıyor (Laravel'in kendi önerdiği desen).
> - Trafik gerçekten büyürse (çok sayıda bot/ajans, saniyede onlarca offer) ve
>   izleme/yeniden deneme görünürlüğü ön plana çıkarsa Horizon + Redis'e geçiş
>   değerlendirilebilir — şu an için erken optimizasyon olur.

**Görev 9.4 — Widget bundle CDN/statik dosya sunumu stratejisi** ✅
> `widget/dist/v1/` (`index.html` + `embed.js`, Faz 3.4) versiyonlanmış, self-contained
> statik dosyalar — bir uygulama sunucusu gerektirmiyor, herhangi bir statik
> hosting/CDN'e olduğu gibi taşınabilir.
> - **Öneri: Cloudflare Pages/R2 (ya da eşdeğeri bir statik CDN) + `/v1/` yol
>   öneki.** Müşteri sitelerine verilecek embed kodu
>   `<script src="https://cdn.example.com/v1/embed.js" data-bot-key="...">`
>   şeklinde olur; `backend/.env`'deki `WIDGET_URL` bu CDN kökünü gösterecek
>   şekilde güncellenir (panelin "Kurulum Kodu" ekranı zaten bu değeri okuyor).
> - **Versiyonlama:** `v1/` klasör öneki zaten var (Faz 3.4). Gelecekte
>   API sözleşmesini bozan bir widget değişikliği gerekirse `v2/` olarak
>   paralel yayımlanır — mevcut müşteri sitelerindeki `<script>` etiketleri
>   (hâlâ `v1/embed.js`'e işaret eden) hiç dokunulmadan çalışmaya devam eder.
> - **Cache stratejisi:** `index.html`/`embed.js` immutable değil (aynı `v1/`
>   yolu üzerine güncellenebilir), bu yüzden CDN'de kısa TTL + cache-busting
>   yerine `Cache-Control: no-cache` (ya da kısa `max-age` + revalidate)
>   uygun — agresif immutable cache, bir bugfix'in müşteri sitelerine
>   yansımasını günlerce geciktirebilir.
> - CORS zaten `*` (Faz 4), bu yüzden CDN'in kendi domain'i backend'in CORS
>   ayarını etkilemiyor — herhangi bir CDN seçilebilir, backend tarafında ek
>   bir yapılandırma gerekmez.

---

## Öneri: Claude Code ile Çalışma Sırası

1. Faz 0 → Faz 1 → Faz 2 (temel iskelet + panel) tek seferde, birbirini takip eden görevler olarak verilebilir.
2. Faz 3 (widget) ve Faz 4 (API) paralel geliştirilebilir, birbirine bağımlı olduklarından API sözleşmesini (endpoint isimleri, request/response şekli) önce sabitleyip her ikisine de aynı sözleşmeyi vermek işi hızlandırır.
3. Faz 5-6 (AI + email) — bu faz gerçek API key gerektirdiği için ayrı bir oturumda, test verisiyle ele alınmalı.
4. Faz 7 (raporlama) en sona bırakılmamalı — session_events yapısı Faz 1'de doğru kurulmazsa burada geriye dönüp veri modelini değiştirmek gerekir. Bu yüzden Faz 1.1'deki `session_events` tablosunu tasarlarken Faz 7'deki rapor ihtiyaçlarını göz önünde bulundur.

---

## FAZ 10 — Backlog (2026-07-11'de eklendi, henüz başlanmadı)

> Kullanıcının tek seferde verdiği geniş bir yapılacaklar listesi. Bu fazdaki
> hiçbir madde henüz uygulanmadı — sırayla, tek tek ele alınacak. Her madde
> bittiğinde `- [ ]` → `- [x]` yapılıp kısa bir not eklenmeli (diğer fazlardaki
> desenle aynı).

### Marka / Ürün Adı
- [x] Chat bubble'da "Powered by NV Agent" yazsın. — `WidgetPanel.jsx`'e tüm durumlarda (soru/gönderiliyor/teşekkür/hata) görünen sabit bir footer eklendi, canlıda widget CDN'ine deploy edildi.
- [x] Ürün adı "NV Agent" olarak güncellensin (panel, site ayarları, vb. her yerde). — `APP_NAME` (.env + .env.example), `welcome.blade.php`, `IyzicoClient.php` içindeki sabit "Dreambot" referansları güncellendi; `SiteSetting.site_name` boş olduğu için `config('app.name')` fallback'i devrede — panelde `<title>NV Agent` olarak doğrulandı.

### Widget / Chat Bubble Özelleştirme
- [x] Chat bubble tasarımı daha da özelleştirilebilsin (renk ayarları, font). — Bot Ayarları'na "Panel Teması" (koyu/açık), "Panel Arka Plan Rengi" (opsiyonel özel renk) ve "Yazı Tipi" (7 hazır Google Font) eklendi. Widget'taki tüm hardcoded koyu tema class'ları CSS custom property'lere taşındı (`widget/src/utils/theme.js`). Bu sırada canlıda kritik bir bug bulundu ve düzeltildi: domain'i boş bir bot, gerçek ziyaretçi isteğinde (Origin header'lı) `BotOriginGuard`'da TypeError ile 500 veriyordu — artık düzgün fallback'e düşüyor.
- [x] Chat bubble içeriği (metinleri) kelimesi kelimesine özelleştirilebilsin. — Yeni "Chat Metinleri" ekranı: platform genelindeki (superadmin "Çeviriler") 14 metnin her biri bot bazında ezilebiliyor (`bots.widget_strings` json), boş bırakılan alan platform varsayılanında kalıyor. `Api\V1\BotController` merge mantığı canlıda test edildi.
- [ ] Chat bubble'a özel CSS yazılabilsin (belki — kesin değil, değerlendirilecek).
- [~] ~~Hazır maskotlar listesinin en sonuna, tıklanabilir dotted-border'lı bir daire eklensin...~~ **VAZGEÇİLDİ** (2026-07-11) — bu, bir görsel üretim AI'ı (ör. OpenAI/DALL-E, Gemini Imagen, Stability AI) entegrasyonu gerektiriyordu; şu an kullanılan Claude/Anthropic API'si görsel üretmiyor. Kullanıcı yeni bir sağlayıcı/API key eklemek yerine bu özellikten vazgeçmeyi tercih etti.

### Soru Akışı
- [x] Soru Akışı ekranında bir uyarı gösterilsin: "Soru akışınızda e-posta tipi bir soru olması gereklidir." Kullanıcı e-posta sorusu olmadan akışı kaydetmeye/yayınlamaya çalışırsa kaydetmesin, sadece uyarı versin. — E-posta sorusu yoksa kalıcı bir uyarı banner'ı gösteriliyor, "Yeni Versiyon Yayınla" butonu disabled oluyor; backend'de de `QuestionFlowController::publish()` aynı kontrolü zorunlu kılıyor (buton bypass edilse bile). Canlıda test edildi.
- [x] Soru tipine "dosya" eklensin. Yalnızca PDF, DOCX, CSV, XLSX formatlarına izin verilsin; sıkı güvenlik önlemleri olsun (dosya boyutu sınırı, dosya içeriği doğrulama/MIME kontrolü, vb.). — `questions.type` ENUM'ı genişletildi, gerçek içerik bazlı MIME doğrulama (uzantı spoofing'e karşı test edildi: .pdf uzantılı PHP betiği reddedildi), max 5MB, rastgele isimlendirilmiş dosyalar herkese açık OLMAYAN `local` diskte, panelden kimlik doğrulamalı indirme. Production PHP-FPM upload limiti (2M→8M) düzeltildi. Canlıda uçtan uca doğrulandı.

### Teklif Mektubu
- [x] Şablon seçim ekranında, seçeneklerin altında şablonların görsel bir örneği (küçük önizleme/thumbnail) de gösterilsin. — Her hazır şablon bot'un kendi vurgu rengi/maskotuyla önceden render edilip küçültülmüş bir sandboxed iframe'de kartın altında gösteriliyor (ayrı bir görsel üretim adımı yok, gerçek render'ın birebir küçültülmüş hali).
- [x] Teklif mektubu için ayrı bir "ayarlar" bölümü olmalı: CC'ye eklenecek kişi, teklif gönderildiğinde bildirim maili gönderilip gönderilmeyeceği (gönderilecekse hangi adrese), AI'ın tonu ve AI'a verilecek ekstra/detaylı bilgiler gibi ayarlar burada olmalı. (İleride birden fazla AI sağlayıcısı eklenirse "hangi AI kullanılsın" seçeneği de buraya eklenebilir — şimdilik sabit Claude kullanılıyor.) — Teklif Mektubu ekranına yeni bir "Ayarlar" bölümü eklendi (CC e-postası, bildirim toggle'ı + adresi, AI tonu, AI'a ekstra bilgi). `ai_tone`/yeni `ai_extra_info` client seviyesinde, `OfferPromptBuilder` prompt'a gömüyor.
- [x] Panel kullanıcısı isterse teklif mektubunu kendi e-posta adresinden gönderebilsin — bunun için bot/client bazında özel SMTP bilgileri girilebilecek bir alan açılmalı. — Bot bazlı özel SMTP (host/port/kullanıcı/şifre-encrypted/şifreleme/gönderen adres-adı) eklendi; açıksa `SendOfferEmailJob` teklifi o SMTP üzerinden gönderiyor, kapalıysa platformun genel SMTP'si kullanılmaya devam ediyor.

### Abonelik
- [x] Abonelik ekranında geçmiş ödemeler (subscription_payments) listelensin. — `SubscriptionController::show()` artık ödeme kayıtlarını (en yeniden eskiye) view'e geçiriyor; Abonelik ekranına "Ödeme Yöntemi" ile "Plan Değişikliği" arasında tutar/tarih/durum (başarılı-başarısız + başarısızlık nedeni) gösteren bir liste eklendi.
- [x] Aboneliğin durumu pasifse (aktif değilse) botun kendisi de pasif olmalı ve plan durumu tekrar aktif olana kadar bot aktif edilemesin. — `Subscription::isActive()` eklendi (yalnızca active/trialing aktif sayılır); model event'i status past_due/canceled'a düştüğünde client'ın tüm botlarını otomatik pasife çekiyor; `BotController::update()`/`toggleActive()` artık aktivasyon anında aboneliğin aktif olduğunu da kontrol ediyor.

### UI/UX
- [x] Dark mod'da bot durumu (aktif/pasif göstergesi) ile yan yana duran başka bir öğe var, ikisi karışabiliyor — bu alanda bir görsel iyileştirme yapılmalı. — Bot durumu göstergesi kendi pill (bg-[var(--page)]) kapsayıcısına alındı, tema değiştirme butonuyla arasına boşluk eklendi; dark modda birbirine benzeyen iki küçük kontrol artık görsel olarak ayrışıyor.
- [x] Sidebar'ı daraltabileceğimiz bir buton eklensin (navigasyonun en soluna). — Sidebar logo satırına (yalnızca masaüstü/lg+) bir daralt/genişlet butonu eklendi; tercih localStorage'da tutuluyor, tema toggle'ıyla aynı FOUC-önleme deseniyle sayfa açılışında zıplama olmadan uygulanıyor.

### Superadmin
- [x] Superadmin bir kullanıcının botunu pasif yaptığında, o kullanıcı kendi botunu bir daha hiçbir şekilde (panelden) aktif edemesin — sadece bizden (superadmin'den) talep etmesi gerekiyor. Bu bir "ban" mekanizması, kullanıcı kendi kendine geri açamamalı. — `bots.banned_at` eklendi; superadmin pasife çekince dolduruluyor, kullanıcı bu doluyken botu tekrar aktif edemiyor (422/form hatası), yalnızca superadmin aktif ederken temizleniyor. Kullanıcının kendi pasife aldığı botlarda bu alan hiç dolmuyor.
- [x] Superadmin "Kullanıcılar" tablosunda, kullanıcının aktif paketi de bir kolon olarak gösterilsin. — `UserController::index()` `client.subscription.pricingPlan`'ı eager load ediyor, tabloya durum rengiyle (aktif/deneme/gecikmiş/iptal) bir "Plan" kolonu eklendi.
- [x] "Planlar" ekranında plan oluştururken, o planın hangi özelliklere/yetkilere erişebildiği toggle'lanabilsin (örn. Başlangıç paketinde "Özel Teklif Mektubu Oluşturma" özelliği kapalı olabilsin gibi bir özellik/yetki matrisi). — `plans.feature_flags` (json) + `Plan::TOGGLEABLE_FEATURES` sabit listesi eklendi, plan formunda checkbox grubu olarak düzenlenebiliyor. `Client::hasFeature()` zinciriyle enforce ediliyor. **2026-07-11 güncellemesi**: liste 2'den 13'e çıkarıldı — widget tema/renk/font özelleştirme, Chat Metinleri özelleştirme, teklif mektubu özel HTML şablonu, özel SMTP, CC/bildirim ayarları, PDF/Excel dışa aktarma, Raporlar erişimi, özel paket tanımlama, soru akışında dallanma, özel maskot yükleme de artık plan bazlı kısıtlanabiliyor; UI'da da ilgili bölümler kilit notuyla gizleniyor.

### Çeviri Sistemi
- [ ] Çeviri ekranı sadece chatbot widget'ı için değil, panelin kendisi için de geçerli olmalı (panel arayüzü metinleri de çevrilebilsin).

### Tema / Landing Page
- [x] Login ekranı sabit (light) temada kalsın; ayrıca login ekranı tarayıcının/sistemin renk temasına (dark/light) otomatik adapte olabilsin — landing page için de aynı şekilde. — Kullanıcıya soruldu, "sistem temasına otomatik adapte olsun" tercih edildi. `guest.blade.php` ve `welcome.blade.php` artık panelin manuel tema toggle'ından (localStorage) bağımsız, sadece `prefers-color-scheme` ile otomatik dark/light gösteriyor. Landing page eskiden sabit koyu temaydı, artık `:root` light varsayılan + `@media(prefers-color-scheme:dark)` ile 198 `var(--...)` kullanımı otomatik uyum sağlıyor.
- [x] Landing page'deki fiyatlandırma paketleri, superadmin panelinden girilen gerçek planlarla senkron/eşit olsun (statik/sabit metin olmaktan çıksın). — `/` rotası artık `Plan::where('is_active', true)` kayıtlarını view'e geçiriyor, fiyatlandırma kartları @foreach ile gerçek ad/fiyat/features listesini render ediyor (ortadaki plan vurgulanıyor). Mevcut 3 planın features'ı tek seferlik bir migration'la dolduruldu, bundan sonrası superadmin "Planlar" ekranından yönetiliyor.
- [x] Footer'da "Giriş Yap" yanına "Kayıt Ol" da eklensin: "Giriş Yap • Kayıt Ol" şeklinde. — `welcome.blade.php` footer'ına eklendi.
- [ ] Landing page tasarımı detaylandırılıp bağımsız bir WordPress teması haline getirilmeli.

### Raporlama / Dışa Aktarma
- [x] Kullanıcı, bir oturum detayını PDF olarak indirebilmeli. — `SessionController::exportPdf()` + `panel/sessions/pdf.blade.php` (barryvdh/laravel-dompdf).
- [x] Kullanıcı, tüm oturum detaylarını (liste) Excel olarak indirebilmeli. — `SessionController::exportExcel()` + `App\Exports\SessionsExport`.
- [x] Raporlar ekranı da aynı şekilde PDF ve Excel olarak indirilebilmeli. — `ReportController::exportPdf()`/`exportExcel()`, seçili tarih aralığı filtresi export'a da taşınıyor. Not: `maatwebsite/excel` production'ın PHP 8.5'iyle uyumsuz çıktı (phpoffice/phpspreadsheet ^1.30'a kilitli, o da PHP <8.5 istiyor) — paket kaldırılıp phpoffice/phpspreadsheet ^5.8 doğrudan kullanıldı, production'da uçtan uca doğrulandı.

### Güvenlik
- [x] Sitenin tamamında kapsamlı bir güvenlik denetimi yapılıp bulunan bug'lar düzeltilmeli. — Yetkilendirme (authorize/policy, IDOR), dosya yükleme/indirme, XSS/HTML sanitization, SQL injection, hassas veri sızıntısı (encrypted/Hidden tutarlılığı), CSRF/rate limiting, widget public API, şifre/oturum yönetimi, superadmin yetkilendirmesi denetlendi. 2 gerçek bulgu düzeltildi: (1) [Kritik] `GoogleAuthController::callback()`'te Google ile girişte session fixation — `Auth::login()` öncesi `session()->regenerate()` eksikti, eklendi. (2) [Orta] 2FA kurulum onayında (`TwoFactorAuthenticationController::confirm()`) rate limit yoktu, giriş challenge'ıyla aynı 5/dk sınır eklendi. Geri kalan alanlar (mass assignment, sanitization, SQLi, superadmin route'ları) sağlam bulundu.
- [x] 2FA (iki faktörlü kimlik doğrulama) eklenmeli. — pragmarx/google2fa + bacon/bacon-qr-code ile TOTP tabanlı 2FA: Profilim ekranından etkinleştirme (QR + kod onayı + kurtarma kodları), giriş akışında (hem normal hem Google ile girişte) 2FA açık hesaplarda gerçek login yalnızca doğru kod/kurtarma koduyla gerçekleşiyor. Production'da (PHP 8.5) uçtan uca doğrulandı.