export const DEFAULT_THEME_COLOR = '#7c5cfc'

function hexToRgb(hex) {
  const normalized = hex.replace('#', '')
  const full =
    normalized.length === 3
      ? normalized
          .split('')
          .map((c) => c + c)
          .join('')
      : normalized
  const value = parseInt(full, 16)
  return { r: (value >> 16) & 255, g: (value >> 8) & 255, b: value & 255 }
}

/** Bir hex rengi verilen yüzde kadar açar (pozitif) veya koyulaştırır (negatif). */
export function shade(hex, percent) {
  const { r, g, b } = hexToRgb(hex)
  const target = percent < 0 ? 0 : 255
  const ratio = Math.abs(percent) / 100
  const mix = (channel) => Math.round((target - channel) * ratio) + channel
  return `rgb(${mix(r)}, ${mix(g)}, ${mix(b)})`
}

export function withAlpha(hex, alpha) {
  const { r, g, b } = hexToRgb(hex)
  return `rgba(${r}, ${g}, ${b}, ${alpha})`
}
