import { i18n, type Locale } from '@/i18n'

// Browsers ship patchy Uzbek data for Intl (Chrome prints "M10 6, Tue"),
// so Uzbek names come from our own tables; ru/en use Intl.
const UZ = {
  months: ['yanvar', 'fevral', 'mart', 'aprel', 'may', 'iyun', 'iyul', 'avgust', 'sentabr', 'oktabr', 'noyabr', 'dekabr'],
  weekdays: ['yakshanba', 'dushanba', 'seshanba', 'chorshanba', 'payshanba', 'juma', 'shanba'],
}
const UZ_CYRL = {
  months: ['январ', 'феврал', 'март', 'апрел', 'май', 'июн', 'июл', 'август', 'сентабр', 'октабр', 'ноябр', 'декабр'],
  weekdays: ['якшанба', 'душанба', 'сешанба', 'чоршанба', 'пайшанба', 'жума', 'шанба'],
}

const pad = (n: number) => String(n).padStart(2, '0')

function uzTable(locale: Locale) {
  return locale === 'uz' ? UZ : locale === 'uz_cyrillic' ? UZ_CYRL : null
}

/** "seshanba, 6-oktabr" / "вторник, 6 октября" */
export function formatLongDay(date: Date): string {
  const locale = i18n.global.locale.value as Locale
  const table = uzTable(locale)
  if (table) return `${table.weekdays[date.getDay()]}, ${date.getDate()}-${table.months[date.getMonth()]}`
  return new Intl.DateTimeFormat(locale, { weekday: 'long', day: 'numeric', month: 'long' }).format(date)
}

/** "dekabr 2026" / "декабрь 2026 г." — a month heading. */
export function formatMonth(date: Date): string {
  const locale = i18n.global.locale.value as Locale
  const table = uzTable(locale)
  if (table) return `${table.months[date.getMonth()]} ${date.getFullYear()}`
  return new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric' }).format(date)
}

/** "6-okt 2026" style short date; `withTime` adds "14:05". */
export function formatDate(value: string | Date | null | undefined, withTime = false): string {
  if (!value) return '—'
  const date = value instanceof Date ? value : new Date(value.replace(' ', 'T'))
  if (Number.isNaN(date.getTime())) return String(value)

  const locale = i18n.global.locale.value as Locale
  const table = uzTable(locale)
  const time = withTime ? ` ${pad(date.getHours())}:${pad(date.getMinutes())}` : ''
  if (table) return `${date.getDate()}-${table.months[date.getMonth()]!.slice(0, 3)} ${date.getFullYear()}${time}`
  const day = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', year: 'numeric' }).format(date)
  return day + time
}

/** Money as "130 000 UZS". */
export function formatMoney(amount: string | number | null | undefined, currency?: string | null): string {
  if (amount === null || amount === undefined || amount === '') return '—'
  const n = Number(amount)
  const text = Number.isFinite(n)
    ? n.toLocaleString('ru-RU', { maximumFractionDigits: 2 }).replace(/,/g, '.')
    : String(amount)
  return currency ? `${text} ${currency}` : text
}

/** "hozirgina", "5 daqiqa oldin", "kecha 14:05", or a date for older items. */
export function formatRelative(value: string | null | undefined): string {
  if (!value) return ''
  const date = new Date(value)
  const diff = (Date.now() - date.getTime()) / 1000
  const { t } = i18n.global
  if (diff < 60) return t('time.just_now')
  if (diff < 3600) return t('time.minutes_ago', { n: Math.floor(diff / 60) })
  if (diff < 6 * 3600) return t('time.hours_ago', { n: Math.floor(diff / 3600) })
  const today = new Date()
  const time = `${pad(date.getHours())}:${pad(date.getMinutes())}`
  if (date.toDateString() === today.toDateString()) return `${t('time.today')} ${time}`
  const yesterday = new Date(today.getTime() - 86400000)
  if (date.toDateString() === yesterday.toDateString()) return `${t('time.yesterday')} ${time}`
  return formatDate(date, true)
}
