import { execFileSync } from 'node:child_process'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const __dirname = path.dirname(fileURLToPath(import.meta.url))
const CONTAINER = process.env.SAIL_CONTAINER ?? 'backend-laravel.test-1'
const SEED_SCRIPT_PATH = path.join(__dirname, 'seed-e2e-bot.php')
const CONTAINER_TMP_PATH = '/tmp/seed-e2e-bot.php'

/**
 * Testler backend'e karşı gerçek bir bot bekliyor (bkz. seed-e2e-bot.php).
 * Bu, e2e testlerinin Docker Sail'in ayakta olmasına bağlı olduğu anlamına
 * gelir — docs/archive/roadmap.md'nin Faz 4 doğrulama notundaki manuel kurulumla aynı önkoşul.
 */
export default function globalSetup() {
  try {
    execFileSync('docker', ['cp', SEED_SCRIPT_PATH, `${CONTAINER}:${CONTAINER_TMP_PATH}`], {
      stdio: 'inherit',
    })
    execFileSync('docker', ['exec', CONTAINER, 'php', 'artisan', 'tinker', CONTAINER_TMP_PATH], {
      stdio: 'inherit',
      env: { ...process.env, MSYS_NO_PATHCONV: '1' },
    })
  } catch (error) {
    throw new Error(
      `E2E test bot'u backend'de oluşturulamadı. Docker Sail'in ayakta olduğundan emin olun ` +
        `(backend/ içinde \`./vendor/bin/sail up\`), container adı farklıysa SAIL_CONTAINER ` +
        `env değişkeniyle geçin.\nOrijinal hata: ${error.message}`
    )
  }
}
