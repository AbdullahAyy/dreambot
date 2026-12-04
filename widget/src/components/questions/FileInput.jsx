import { useState } from 'react'
import { DEFAULT_THEME_COLOR } from '../../utils/color'

const ALLOWED_EXTENSIONS = ['pdf', 'docx', 'csv', 'xlsx']
const MAX_SIZE_BYTES = 5 * 1024 * 1024

/**
 * "file" tipi soru — ziyaretçi PDF/DOCX/CSV/XLSX yükleyebilir (bkz.
 * docs/archive/roadmap.md Faz 10 madde 7). Burada uygulanan uzantı/boyut kontrolü
 * yalnızca UX içindir (kullanıcıya anında geri bildirim) — gerçek güvenlik
 * kontrolü (içerik bazlı MIME doğrulama) backend'de
 * `AnswerController::storeUploadedFile()` içinde yapılır, buradaki kontrol
 * atlanabilir/manipüle edilebilir kabul edilir.
 */
export default function FileInput({ themeColor, disabled, onAnswer, strings }) {
  const [file, setFile] = useState(null)
  const [error, setError] = useState('')
  const color = themeColor || DEFAULT_THEME_COLOR

  function handleChange(event) {
    const selected = event.target.files[0]
    if (!selected) return

    const extension = selected.name.split('.').pop()?.toLowerCase()
    if (!extension || !ALLOWED_EXTENSIONS.includes(extension)) {
      setError(strings.file_type_invalid)
      setFile(null)
      event.target.value = ''
      return
    }

    if (selected.size > MAX_SIZE_BYTES) {
      setError(strings.file_too_large)
      setFile(null)
      event.target.value = ''
      return
    }

    setError('')
    setFile(selected)
  }

  function submit() {
    if (!file) return
    onAnswer(file)
  }

  return (
    <div className="space-y-3">
      <label className="flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-[var(--w-border-strong)] bg-[var(--w-surface)] px-4 py-6 text-center transition hover:bg-[var(--w-surface-hover)]">
        <svg
          viewBox="0 0 24 24"
          fill="none"
          className="h-6 w-6 shrink-0 text-[var(--w-text-muted)]"
        >
          <path
            d="M12 16V4m0 0L7 9m5-5l5 5M5 20h14"
            stroke="currentColor"
            strokeWidth={1.6}
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
        <span className="text-xs text-[var(--w-text-muted)]">
          {file ? file.name : strings.file_dropzone}
        </span>
        <input
          type="file"
          accept=".pdf,.docx,.csv,.xlsx"
          disabled={disabled}
          onChange={handleChange}
          className="hidden"
        />
      </label>

      {error && <p className="text-xs text-rose-400">{error}</p>}

      <button
        type="button"
        disabled={disabled || !file}
        onClick={submit}
        className="flex w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm"
        style={{ backgroundColor: color }}
      >
        {strings.send}
      </button>
    </div>
  )
}
