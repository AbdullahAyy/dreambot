import { expect, test } from '@playwright/test'

// global-setup.mjs bu public_key'e sahip bir bot + 3 soruluk akış oluşturur.
const BOT_KEY = 'e2e-widget-test-bot-key'

test('ziyaretçi widget üzerinden anketi tamamlayıp teşekkürler ekranını görür', async ({
  page,
}) => {
  await page.goto(`/test-embed.html?bot=${BOT_KEY}`)

  const widget = page.frameLocator('iframe[title="Chatbot"]')

  await widget.getByRole('button', { name: 'Sohbeti aç' }).click()

  // Soru 1: single_choice
  await widget.getByRole('button', { name: 'Web Sitesi' }).click()

  // Soru 2: multi_choice
  await widget.getByText('SEO').click()
  await widget.getByRole('button', { name: 'Devam Et' }).click()

  // Soru 3: text (akıştaki son soru). Cevap metni kasıtlı olarak "teşekkürler"
  // kelimesini içermiyor — aksi halde textarea'nın değeri de getByText'in
  // eşleşmesine girip aşağıdaki assertion'ı olması gerekenden çok daha erken
  // (gerçek durum geçişinden önce) "görünür" bulduruyordu.
  await widget.getByPlaceholder('Cevabınızı yazın…').fill('Merhaba, bu bir testtir.')
  await widget.getByRole('button', { name: 'Gönder' }).click()

  await expect(widget.getByText('Teşekkürler!')).toBeVisible({ timeout: 10_000 })

  // Teşekkürler ekranı bir süre sonra (varsayılan 10sn hareketsizlik) kendiliğinden
  // kapanıp bubble'a dönmeli.
  await expect(widget.getByRole('button', { name: 'Sohbeti aç' })).toBeVisible({
    timeout: 13_000,
  })
})
