import { i18n } from '@/i18n'
import type { ServiceEntry, ServiceItem, ServiceRecord, ServiceType } from '@/types/carrier'

/** Identity colour per job type; a label always sits beside it. */
export const SERVICE_COLOR: Record<ServiceType, string> = {
  oil_change: '#d97706',
  tire_change: '#475569',
  repair: '#7c3aed',
  inspection: '#0d9488',
  other: '#64748b',
}

const n = (v: number) => Math.abs(v).toLocaleString('ru-RU')

/**
 * "400 km qoldi · 12 kun", "1 200 km o'tdi" — whichever limits the record
 * sets, km first. Empty when it sets none.
 */
export function dueText(entry: Pick<ServiceEntry, 'km_left' | 'days_left'>): string {
  const { t } = i18n.global
  const parts: string[] = []
  if (entry.km_left !== null) {
    parts.push(entry.km_left > 0 ? t('carrier.service.due.km_left', { n: n(entry.km_left) }) : t('carrier.service.due.km_over', { n: n(entry.km_left) }))
  }
  if (entry.days_left !== null) {
    parts.push(entry.days_left >= 0 ? t('carrier.service.due.days_left', { n: entry.days_left }) : t('carrier.service.due.days_over', { n: n(entry.days_left) }))
  }
  return parts.join(' · ')
}

/** "12 kun oldin", "bugun", "3 oy oldin". */
export function agoText(days: number): string {
  const { t } = i18n.global
  if (days <= 0) return t('carrier.service.ago.today')
  if (days < 45) return t('carrier.service.ago.days', { n: days })
  if (days < 365) return t('carrier.service.ago.months', { n: Math.round(days / 30) })
  return t('carrier.service.ago.years', { n: Math.round((days / 365) * 10) / 10 })
}

/** "1-o'q, chap", "2-o'q, o'ng, ichki", "Zapas". */
export function wheelLabel(item: Pick<ServiceItem, 'axle' | 'side' | 'place'>): string {
  const { t } = i18n.global
  if (item.side === 'spare') return t('carrier.service.tires.spare')
  return [
    t('carrier.service.tires.axle_n', { n: item.axle }),
    item.side ? t(`carrier.service.tires.side.${item.side}`) : null,
    item.place ? t(`carrier.service.tires.place.${item.place}`) : null,
  ]
    .filter(Boolean)
    .join(', ')
}

/** One line saying what the record was about, for the timeline title. */
export function recordHeadline(r: ServiceRecord): string {
  const { t } = i18n.global
  if (r.type === 'oil_change') {
    const d = r.details ?? {}
    return [d.oil_brand, d.viscosity, d.liters ? t('carrier.service.oil.liters_n', { n: d.liters }) : null].filter(Boolean).join(' · ')
  }
  if (r.type === 'tire_change') {
    const brands = [...new Set(r.items.map((i) => [i.tire_brand, i.tire_size].filter(Boolean).join(' ')).filter(Boolean))]
    return [t('carrier.service.tires.count', { n: r.items.length }), ...brands].join(' · ')
  }
  if (r.type === 'repair') {
    return [...new Set(r.items.map((i) => (i.component ? t(`carrier.service.components.${i.component}`) : '')).filter(Boolean))].join(', ')
  }
  return ''
}

export function todayStr(): string {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

export function addDays(date: string, days: number): string {
  const d = new Date(`${date}T00:00:00`)
  d.setDate(d.getDate() + days)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

export function daysBetween(a: string, b: string): number {
  return Math.round((new Date(`${b}T00:00:00`).getTime() - new Date(`${a}T00:00:00`).getTime()) / 86400000)
}
