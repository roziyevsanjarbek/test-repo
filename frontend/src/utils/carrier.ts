import { i18n } from '@/i18n'
import type { CargoAssignment, Employment, EmploymentReview, TerminationType, TripJob, TripLocation } from '@/types/carrier'

export const initials = (name?: string | null) =>
  (name || '?')
    .split(/\s+/)
    .map((w) => w[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()

const parse = (v: string | null | undefined) => (v ? new Date(v.replace(' ', 'T')) : null)

/** Whole months between two dates (the end defaults to today). */
export function monthsBetween(start: Date, end: Date = new Date()): number {
  return Math.max(0, (end.getFullYear() - start.getFullYear()) * 12 + (end.getMonth() - start.getMonth()) - (end.getDate() < start.getDate() ? 1 : 0))
}

/** "1 yil 5 oy", "3 oy", "1 oydan kam". */
export function formatMonths(months: number): string {
  const { t } = i18n.global
  if (months < 1) return t('carrier.application.duration.less')
  const y = Math.floor(months / 12)
  const m = months % 12
  return [y ? t('carrier.application.duration.years', { n: y }) : '', m ? t('carrier.application.duration.months', { n: m }) : '']
    .filter(Boolean)
    .join(' ')
}

export function age(birthDate: string | null | undefined): number | null {
  const d = parse(birthDate)
  return d ? Math.floor(monthsBetween(d) / 12) : null
}

export interface EmploymentView extends Employment {
  start: Date | null
  end: Date | null
  ongoing: boolean
  months: number | null
  review: EmploymentReview | null
  mine: boolean
}

/** Newest first, with computed period, length, review and "is it us". */
export function employmentTimeline(history: Employment[], reviews: EmploymentReview[], myCarrierId?: number): EmploymentView[] {
  const byId = new Map(reviews.map((r) => [r.employee_id, r]))
  return history
    .map((e) => {
      const start = parse(e.started_at) ?? parse(e.created_at)
      const ongoing = e.status === 'active' || e.status === 'paused'
      const end = parse(e.ended_at) ?? (ongoing ? new Date() : null)
      return {
        ...e,
        start,
        end,
        ongoing: ongoing && !e.ended_at,
        months: start && end ? monthsBetween(start, end) : null,
        review: byId.get(e.id) ?? null,
        mine: !!myCarrierId && e.carrier_id === myCarrierId,
      }
    })
    .sort((a, b) => (b.start?.getTime() ?? 0) - (a.start?.getTime() ?? 0))
}

export interface HistorySummary {
  workplaces: number
  totalMonths: number
  averageMonths: number | null
  fired: number
  rating: number | null
  ratingCount: number
}

export function historySummary(items: EmploymentView[]): HistorySummary {
  const timed = items.filter((i) => i.months !== null)
  const totalMonths = timed.reduce((s, i) => s + (i.months ?? 0), 0)
  const ratings = items.map((i) => i.review?.rating).filter((r): r is number => typeof r === 'number')
  return {
    workplaces: new Set(items.map((i) => i.carrier_id)).size,
    totalMonths,
    averageMonths: timed.length ? Math.round(totalMonths / timed.length) : null,
    fired: items.filter((i) => i.termination_type === 'fired').length,
    rating: ratings.length ? Math.round((ratings.reduce((s, r) => s + r, 0) / ratings.length) * 10) / 10 : null,
    ratingCount: ratings.length,
  }
}

/** Colour of a termination badge: dismissal is the strongest signal. */
export const TERMINATION_TONE: Record<TerminationType, 'red' | 'amber' | 'slate' | 'blue' | 'gray'> = {
  fired: 'red',
  resigned: 'amber',
  contract_expired: 'slate',
  mutual_agreement: 'blue',
  other: 'gray',
}

/** "mar 2024" in the UI language. */
export function monthYear(d: Date | null): string {
  if (!d) return '—'
  const locale = i18n.global.locale.value
  const uz = ['yan', 'fev', 'mar', 'apr', 'may', 'iyun', 'iyul', 'avg', 'sen', 'okt', 'noy', 'dek']
  const cyr = ['янв', 'фев', 'мар', 'апр', 'май', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек']
  if (locale === 'uz') return `${uz[d.getMonth()]} ${d.getFullYear()}`
  if (locale === 'uz_cyrillic') return `${cyr[d.getMonth()]} ${d.getFullYear()}`
  return new Intl.DateTimeFormat(locale, { month: 'short', year: 'numeric' }).format(d)
}

/** A transport type's name in the current language (uz → name, ru → name_ru, en → translations.en). */
export function transportName(tt: { name: string; name_ru?: string | null; translations?: unknown } | null | undefined): string {
  if (!tt) return '—'
  const locale = i18n.global.locale.value
  if (locale === 'ru' && tt.name_ru) return tt.name_ru
  if (locale === 'en' && tt.translations) {
    try {
      const map = (typeof tt.translations === 'string' ? JSON.parse(tt.translations) : tt.translations) as Record<string, string>
      if (map.en) return map.en
    } catch {
      // fall through
    }
  }
  return tt.name
}

/** "01A123BC" → region "01" and the rest "A 123 BC", as on an Uzbek plate. */
export function splitPlate(plate: string): { region: string; rest: string } {
  const clean = plate.replace(/\s+/g, '').toUpperCase()
  const m = clean.match(/^(\d{2})([A-Z]?)(\d{3})([A-Z]{2,3})$/) || clean.match(/^(\d{2})(\d{3})([A-Z]{3})$/)
  if (!m) return { region: '', rest: plate.toUpperCase() }
  return m.length === 5 ? { region: m[1]!, rest: [m[2], m[3], m[4]].filter(Boolean).join(' ') } : { region: m[1]!, rest: `${m[2]} ${m[3]}` }
}

/** Today as YYYY-MM-DD in local time (date pickers' value format). */
export function today(): string {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

/** One shape for a trip job's route, whether it points at a platform cargo or was described by the carrier. */
export interface TripView {
  name: string | null
  from: TripLocation | null
  to: TripLocation | null
  weightKg: number | null
  transport: string | null
  loadingAt: string | null
  unloadingAt: string | null
}

export function tripView(job: TripJob): TripView {
  const r = job.route
  return {
    name: r?.cargo_name ?? null,
    from: r?.from ?? null,
    to: r?.to ?? null,
    weightKg: r?.weight ?? null,
    transport: r?.transport_type?.name ?? null,
    loadingAt: r?.loading_at ?? null,
    unloadingAt: r?.unloading_at ?? null,
  }
}

/** "Toshkent, Uzbekistan" — city first, country only when it adds something. */
export function placeName(loc: TripLocation | null | undefined): string {
  if (!loc) return '—'
  return [loc.city?.name, loc.country?.name].filter(Boolean).join(', ') || loc.address || '—'
}

/** Kilograms shown as tonnes when that reads better ("8 t", "750 kg"). */
export function weightLabel(kg: number | null): string | null {
  if (kg == null) return null
  return kg >= 1000 ? `${Math.round((kg / 1000) * 10) / 10} t` : `${kg} kg`
}


/** A trip's route: the one-off trip job it came from. */
export function assignmentView(a: CargoAssignment): TripView | null {
  return a.trip_job ? tripView(a.trip_job) : null
}

/** Google Maps link for a point (no API key needed). */
export const mapsLink = (lat: number, lng: number) => `https://www.google.com/maps?q=${lat},${lng}`
