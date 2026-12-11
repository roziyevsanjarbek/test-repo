/**
 * How busy a checkpoint is, by trucks still in queue that day. Fixed steps
 * (not relative to the busiest one) so a colour means the same thing on
 * every day and every filter.
 */
export type LoadLevel = 'none' | 'low' | 'mid' | 'high'

export const LOAD_LEVELS: LoadLevel[] = ['low', 'mid', 'high', 'none']

export function loadLevel(inQueue: number): LoadLevel {
  if (inQueue <= 0) return 'none'
  if (inQueue < 50) return 'low'
  if (inQueue < 150) return 'mid'
  return 'high'
}

const CYR: Record<string, string> = {
  а: 'a', б: 'b', в: 'v', г: 'g', ғ: 'g', д: 'd', е: 'e', ё: 'yo', ж: 'j', з: 'z', и: 'i', й: 'y', к: 'k', қ: 'q',
  л: 'l', м: 'm', н: 'n', ң: 'n', о: 'o', ө: 'o', п: 'p', р: 'r', с: 's', т: 't', у: 'u', ұ: 'u', ү: 'u', ў: 'o',
  ф: 'f', х: 'x', һ: 'h', ц: 's', ч: 'ch', ш: 'sh', щ: 'sh', ъ: '', ы: 'i', і: 'i', ь: '', э: 'e', ю: 'yu', я: 'ya', ә: 'a',
}

/**
 * Lowercase Latin skeleton for search: checkpoint names are Cyrillic but
 * people type "xorgos", "khorgos" or "Хоргос" — all three must match.
 */
export function searchKey(text: string): string {
  return [...text.toLowerCase()]
    .map((c) => CYR[c] ?? c)
    .join('')
    .replace(/kh/g, 'x')
    .replace(/h/g, 'x')
    .replace(/[''`ʻʼ‘’]/g, '')
    .replace(/[^a-z0-9]+/g, ' ')
    .trim()
}

// Browsers ship patchy Uzbek region names (Chrome falls back to English), so Uzbek comes from here; ru/en use Intl.
const UZ_NAMES: Record<string, [string, string]> = {
  AF: ["Afg'oniston", 'Афғонистон'],
  AZ: ['Ozarbayjon', 'Озарбайжон'],
  BY: ['Belarus', 'Беларус'],
  CN: ['Xitoy', 'Хитой'],
  GE: ['Gruziya', 'Грузия'],
  IR: ['Eron', 'Эрон'],
  KG: ["Qirg'iziston", 'Қирғизистон'],
  KZ: ["Qozog'iston", 'Қозоғистон'],
  LT: ['Litva', 'Литва'],
  MN: ["Mo'g'uliston", 'Мўғулистон'],
  RU: ['Rossiya', 'Россия'],
  TJ: ['Tojikiston', 'Тожикистон'],
  TM: ['Turkmaniston', 'Туркманистон'],
  TR: ['Turkiya', 'Туркия'],
  UZ: ["O'zbekiston", 'Ўзбекистон'],
}
const names = new Map<string, Intl.DisplayNames | null>()

/** Country name in the UI language; the backend only knows Uzbek names. */
export function countryName(code: string | null | undefined, locale: string, fallback?: string | null): string {
  if (!code) return fallback ?? '—'
  const upper = code.toUpperCase()
  if (locale === 'uz' || locale === 'uz_cyrillic') {
    return UZ_NAMES[upper]?.[locale === 'uz' ? 0 : 1] ?? fallback ?? upper
  }
  const tag = locale === 'ru' ? 'ru' : 'en'
  if (!names.has(tag)) {
    try {
      names.set(tag, new Intl.DisplayNames([tag], { type: 'region' }))
    } catch {
      names.set(tag, null)
    }
  }
  return names.get(tag)?.of(upper) ?? fallback ?? upper
}
